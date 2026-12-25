<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Discovery;
use App\Http\Controllers\Inventory;
use App\Http\Controllers\Notifications;
use App\Http\Controllers\Operations;
use App\Http\Controllers\Relations;
use App\Http\Controllers\Security;
use App\Http\Controllers\Shop;
use App\Http\Controllers\Showcase;
use App\Http\Controllers\SystemSettings;
use App\Http\Controllers\Transfer;
use App\Http\Middleware\StoreHeaders;
use App\Services\Finance;
use App\Services\Fulfillment;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::post('/api/cinar', function (Request $r, Finance $finance) {
    $key = (string) config('services.cinar');
    abort_unless(strlen($key) >= 32 && hash_equals($key, (string) $r->bearerToken()), 403);

    return response()->json($finance->command($r->validate(['action' => 'required|string', 'phone' => 'sometimes|string', 'members' => 'sometimes|string|max:4096', 'group' => 'sometimes|string', 'arg' => 'sometimes|nullable|string|max:100'])))->header('Cache-Control', 'no-store');
})->withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    ValidateCsrfToken::class,
    StoreHeaders::class,
])->middleware('throttle:60,1,bot');
Route::view('/giris', 'login')->name('login');
Route::post('/giris', [Security::class, 'login'])->middleware(['guest', 'throttle:5,1,login']);
Route::post('/guvenlik', [Security::class, 'otp'])->middleware(['auth', 'throttle:6,1,otp']);
Route::match(['get', 'post'], '/panel/roller', [Security::class, 'roles'])->middleware(['auth', 'throttle:15,1,roles']);
Route::post('/cikis', function (Request $r) {
    Auth::logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect('/');
});
Route::middleware('auth')->group(function () {
    Route::get('/panel', [AdminController::class, 'index']);
    Route::post('/panel', [AdminController::class, 'save'])->middleware('throttle:10,1,panel');
});

Route::get('/', [Showcase::class, 'home']);
Route::get('/panel/vitrin', [Showcase::class, 'edit'])->middleware('auth');
Route::post('/panel/vitrin/{type}', [Showcase::class, 'save'])->middleware('auth');
Route::get('/katalog', [Shop::class, 'catalog']);
Route::get('/yorum/{id}/fotograf',[Relations::class,'photo'])->whereNumber('id');
Route::get('/urun/{slug}', [Shop::class, 'detail']);
Route::get('/sepet', [Shop::class, 'cart']);
Route::post('/sepet', [Shop::class, 'add']);
Route::post('/siparis', [Shop::class, 'order'])->middleware('throttle:5,1,checkout');
Route::match(['get', 'post'], '/siparis/{token}', [Shop::class, 'track'])->where('token', '[0-9a-f]{64}')->middleware('throttle:30,1,track');
Route::get('/oneri', [Shop::class, 'suggestions'])->middleware('throttle:90,1,suggest');
Route::middleware('auth')->group(function () {
    Route::get('/panel/katalog/{id?}', [Inventory::class, 'index'])->whereNumber('id');
    Route::post('/panel/urun/{id?}', [Inventory::class, 'save'])->whereNumber('id');
    Route::post('/panel/tanim/{type}', [Inventory::class, 'taxonomy']);
});
Route::match(['get', 'post'], '/panel/dekont/{id}', [Shop::class, 'review'])->middleware(['auth', 'throttle:10,1,receipt']);

Route::post('/sepet/secim', [Shop::class, 'options']);
Route::post('/panel/siparis/{id}', [Shop::class, 'deliver'])->middleware(['auth', 'throttle:10,1,deliver']);
Route::post('/siparis/{token}/iade', function (Request $r, string $token) {
    $o = DB::table('orders')->where('token', hash('sha256', $token))->firstOrFail();
    $fields = $r->validate(['note' => 'required|string|max:500']);
    Fulfillment::advance($o->id, $fields + ['delivery' => 'İade Talebi Oluşturuldu'], null);

    return back();
})->middleware('throttle:5,1,returns');

Route::middleware('auth')->group(function () {
    Route::get('/panel/isletme', [Operations::class, 'index']);
    Route::post('/panel/isletme/{type}', [Operations::class, 'store']);
    Route::post('/panel/isletme/{type}/{id}', [Operations::class, 'toggle']);
});
Route::get('/bilgi/{slug}', fn (string $slug) => view('page', ['page' => DB::table('pages')->where('published', true)->where('slug', $slug)->firstOrFail()]));

Route::post('/kayit', [Account::class, 'register'])->middleware(['guest', 'throttle:4,1,register']);
Route::view('/takip', 'recover');
Route::post('/takip', [Account::class, 'recover'])->middleware('throttle:3,5,recover');
Route::get('/parola/{token}', fn (string $token) => view('reset', compact('token')))->name('password.reset');
Route::post('/parola', [Account::class, 'reset'])->middleware('throttle:5,1,pass');
Route::middleware('auth')->group(function () {
    Route::get('/hesabim', [Account::class, 'account'])->name('verification.notice');
    Route::post('/hesabim', [Account::class, 'update'])->middleware('throttle:5,1,account');
    Route::get('/dogrula/{id}/{hash}', function (EmailVerificationRequest $r) {
        $r->fulfill();

        return redirect('/hesabim')->with('ok', 'E-posta doğrulandı.');
    })->middleware('signed')->name('verification.verify');
    Route::post('/dogrula', function (Request $r) {
        if (! $r->user()->hasVerifiedEmail()) {
            $r->user()->sendEmailVerificationNotification();
        }

        return back()->with('ok', 'Doğrulama istendi.');
    })->middleware('throttle:2,5,verify');
});
Route::get('/liste/{list}', [Account::class, 'listing']);
Route::post('/liste/{list}/{id}', [Account::class, 'toggle'])->whereNumber('id');

Route::post('/talep', [Relations::class, 'start'])->middleware('throttle:4,5,contact');
Route::match(['get', 'post'], '/talep/{token}', [Relations::class, 'view'])->where('token', '[0-9a-f]{64}')->middleware('throttle:25,1,inquiry');
Route::view('/iletisim', 'contact');
Route::middleware('auth')->group(function () {
    Route::post('/yorum/{id}', [Relations::class, 'review'])->middleware('throttle:5,1,reviews');
    Route::get('/panel/talepler', [Relations::class, 'inbox']);
    Route::post('/panel/talepler/{id}', [Relations::class, 'answer']);
    Route::post('/panel/gonder/{id}', [Relations::class, 'send'])->middleware('throttle:5,1,send');
    Route::post('/panel/yorum/{id}', [Relations::class, 'moderate']);
});

Route::middleware('auth')->group(function () {
    Route::get('/panel/bildirim', [Notifications::class, 'index']);
    Route::post('/panel/bildirim/deneme', [Notifications::class, 'testTemplate'])->middleware('throttle:45,5,mailtests');
    Route::post('/panel/bildirim/{op}', [Notifications::class, 'save'])->middleware('throttle:12,1,settings');
    Route::get('/panel/rapor', [Notifications::class, 'stats']);
    Route::post('/panel/hatirlat/{reference}', [Notifications::class, 'remind'])->middleware('throttle:5,1,reminders');
});

Route::get('/kategori/{slug}', [Discovery::class, 'category']);
Route::get('/marka/{slug}', [Discovery::class, 'brand']);
Route::get('/sitemap.xml', [Discovery::class, 'feed']);
Route::get('/merchant.xml', [Discovery::class, 'feed']);

Route::middleware(['auth', 'throttle:10,1,transfer'])->group(function () {
    Route::match(['get', 'post'], '/panel/aktar', [Transfer::class, 'preview']);
    Route::post('/panel/aktar/onay', [Transfer::class, 'commit']);
    Route::get('/panel/aktar/{ext}', [Transfer::class, 'export']);
});

Route::match(['post', 'delete'], '/adres/{id?}', [Account::class, 'address'])->middleware(['auth', 'throttle:15,1,address'])->whereNumber('id');
Route::post('/panel/fatura/{id}', [Shop::class, 'invoice'])->middleware(['auth', 'throttle:10,1,invoice']);

Route::post('/panel/yetki', [Security::class, 'permissions'])->middleware(['auth', 'throttle:6,1,permissions']);

Route::match(['get', 'post'], '/panel/sistem', [SystemSettings::class, 'handle'])->middleware(['auth', 'throttle:15,1,system']);

Route::match(['get', 'post'], '/panel/pazarlama', [Notifications::class, 'marketing'])->middleware(['auth', 'throttle:6,1,marketing']);

Route::match(['get', 'post'], '/panel/manuel', [Shop::class, 'draft'])->middleware(['auth', 'throttle:10,1,draft']);
Route::match(['get', 'post'], '/taslak/{token}', [Shop::class, 'receive'])->where('token', '[0-9a-f]{64}')->middleware('throttle:8,1,receive');
Route::post('/stok/{id}', function (Request $r, int $id) {
    if (! $r->user()->hasVerifiedEmail()) {
        return back()->withErrors(['email' => 'Önce e-posta adresinizi doğrulayın.']);
    }
    $product = DB::table('products')->where('active', true)->where('purchasable', true)->whereColumn('stock', '<', 'minimum')->where('id', $id)->firstOrFail();
    $key = ['user_id' => $r->user()->id, 'product_id' => $product->id];
    if ($r->boolean('cancel')) {
        DB::table('stock_alerts')->where($key)->delete();
    } else {
        DB::table('stock_alerts')->updateOrInsert($key, ['created_at' => now(), 'sent_at' => null]);
    }

    return back()->with('ok', $r->boolean('cancel') ? 'Bildirim kaldırıldı.' : 'Ürün stokta olduğunda size e-posta göndereceğiz.');
})->middleware(['auth', 'throttle:10,1,stock']);

Route::get('/rehber', function (Request $r) {
    $r->validate(['konu' => 'nullable|string|max:100']);
    $q = DB::table('pages')->where('published', true)->whereNotNull('topic');
    $topics = (clone $q)->distinct()->orderBy('topic')->pluck('topic');
    $posts = $q->when($r->filled('konu'), fn ($q) => $q->where('topic', $r->konu))->latest('updated_at')->paginate(12)->withQueryString();

    return view('guides', compact('posts', 'topics'));
});
Route::fallback(function (Request $r) {
    $target = DB::table('redirects')->where('source', $r->path())->value('destination');
    abort_unless($target, 404);

    return redirect('/'.$target, 301);
});
