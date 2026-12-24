<?php

use App\Http\Controllers\AdminController;
use App\Services\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::post('/api/cinar', function (Request $r, Finance $finance) {
    $key = (string) config('services.cinar');
    abort_unless(strlen($key) >= 32 && hash_equals($key, (string) $r->bearerToken()), 403);

    return response()->json($finance->command($r->validate(['action' => 'required|string', 'phone' => 'sometimes|string', 'members' => 'sometimes|string|max:4096', 'group' => 'sometimes|string', 'arg' => 'sometimes|nullable|string|max:100'])))->header('Cache-Control', 'no-store');
})->middleware('throttle:60,1');
Route::view('/giris', 'login')->name('login');
Route::post('/giris', function (Request $r) {
    if (! Auth::attempt($r->validate(['email' => 'required|email', 'password' => 'required|string']))) {
        return back()->withErrors(['email' => 'Giriş bilgileri geçersiz.']);
    }
    $r->session()->regenerate();

    return redirect('/panel');
})->middleware('throttle:5,1');
Route::post('/cikis', function (Request $r) {
    Auth::logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect('/');
});
Route::middleware('auth')->group(function () {
    Route::get('/panel', [AdminController::class, 'index']);
    Route::post('/panel', [AdminController::class, 'save'])->middleware('throttle:10,1');
});

use App\Http\Controllers\Shop;

Route::get('/', [Shop::class, 'catalog']);
Route::get('/katalog', [Shop::class, 'catalog']);
Route::get('/urun/{slug}', fn (string $slug) => view('product', ['p' => DB::table('products')->where('active', true)->where('slug', $slug)->firstOrFail()]));
Route::get('/sepet', [Shop::class, 'cart']);
Route::post('/sepet', [Shop::class, 'add']);
Route::post('/siparis', [Shop::class, 'order'])->middleware('throttle:5,1');
Route::match(['get', 'post'], '/siparis/{token}', [Shop::class, 'track'])->where('token', '[0-9a-f]{64}')->middleware('throttle:30,1');
Route::post('/panel/urun', [Shop::class, 'product'])->middleware('auth');
Route::match(['get', 'post'], '/panel/dekont/{id}', [Shop::class, 'review'])->middleware(['auth', 'throttle:10,1']);
