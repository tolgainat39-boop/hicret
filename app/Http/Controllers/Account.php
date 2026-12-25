<?php

namespace App\Http\Controllers;

use App\Http\Requests\Checkout;
use App\Models\User;
use App\Services\Catalog;
use App\Services\Communications;
use App\Services\EmailVerification;
use App\Services\Letters;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class Account
{
    public static function merge(User $u): void
    {
        foreach (session('favorites', []) as $id) {
            DB::table('favorites')->insertOrIgnore(['user_id' => $u->id, 'product_id' => $id]);
        }
        session()->forget('favorites');
    }

    public function register(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:150|unique:users', 'password' => 'required|string|min:12|max:72|confirmed']);
        $u = User::create($data)->refresh();
        Auth::login($u);
        $r->session()->regenerate();
        self::merge($u);
        Communications::alert("Yeni müşteri #$u->id", '/panel/roller');
        if (! Letters::attempt('Üyelik doğrulama', fn () => event(new Registered($u)))) {
            return redirect('/hesabim')->withErrors(['mail' => 'Hesabınız açıldı ancak doğrulama iletisi gönderilemedi. Tekrar kod isteyin.']);
        }

        return redirect('/hesabim')->with('ok', 'Doğrulama kodu ve bağlantısı e-postanıza gönderildi.');
    }

    public function resend(Request $r)
    {
        if ($r->user()->hasVerifiedEmail()) {
            return back()->with('ok', 'E-posta zaten doğrulanmış.');
        }
        if (! Letters::attempt('Doğrulama kodu', fn () => $r->user()->sendEmailVerificationNotification())) {
            return back()->withErrors(['mail' => 'Kod gönderilemedi. Lütfen daha sonra tekrar deneyin.']);
        }

        return back()->with('ok', 'Yeni kod gönderildi. Son gelen kodu kullanın.');
    }

    public function confirmCode(Request $r)
    {
        $code = $r->validate(['code' => 'required|string|regex:/^[0-9]{6}$/D'])['code'];
        if (! $r->user()->hasVerifiedEmail() && ! EmailVerification::confirm($r->user(), $code)) {
            return back()->withErrors(['code' => 'Kod hatalı veya süresi doldu. Son gönderilen kodu kullanın.']);
        }

        return redirect('/hesabim')->with('ok', 'E-posta doğrulandı.');
    }

    public function account(Request $r)
    {
        $orders = DB::table('orders')->where('user_id', $r->user()->id)->latest('id')->paginate(20);

        return response()->view('account', compact('orders') + ['addresses' => DB::table('addresses')->where('user_id', $r->user()->id)->get(), 'inquiries' => DB::table('inquiries')->where('user_id', $r->user()->id)->latest('id')->limit(50)->get()])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:120', 'current_password' => 'nullable|required_with:password|current_password', 'password' => 'nullable|min:12|max:72|confirmed']);
        $u = $r->user();
        $u->marketing_consent = $r->boolean('consent') ? ($u->marketing_consent ?? now()) : null;
        $u->name = $data['name'];
        if ($r->filled('password')) {
            $u->password = $data['password'];
            $u->setRememberToken(Str::random(60));
        }
        $u->save();
        $r->session()->regenerate();

        return back()->with('ok', 'Hesap güncellendi.');
    }

    public function recover(Request $r)
    {
        $data = $r->validate(['email' => 'required|email|max:150', 'order' => 'nullable|integer|min:1']);
        if ($r->filled('order')) {
            $o = DB::table('orders')->where('email', $data['email'])->find($data['order']);
            if ($o?->access && config('mail.default') !== 'log') {
                Mail::raw(url('/siparis/'.decrypt($o->access)), fn ($m) => $m->to($o->email)->subject("HE-$o->id sipariş takibi"));
            }
        } else {
            Letters::attempt('Parola sıfırlama', fn () => Password::sendResetLink(['email' => $data['email']]));
        }

        return back()->with('ok', 'Bilgiler eşleşiyorsa bağlantı e-posta adresinize gönderilecektir.');
    }

    public function reset(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|min:12|max:72|confirmed', 'token' => 'required|string']);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            event(new PasswordReset($user));
            Communications::configure();
            if (in_array(config('mail.default'), ['smtp', 'array'])) {
                Letters::attempt('Parola değişikliği', fn () => Letters::deliver($user->email, 'Parolanız değiştirildi', 'Hesabınızın parolası yenilendi. Bu işlemi siz yapmadıysanız hemen yeni parola isteyin ve mağazayla iletişime geçin.', url('/takip?islem=parola'), false));
            }
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['token' => 'Bağlantı geçersiz veya süresi doldu.']);
        }

        return redirect('/giris')->with('ok', 'Parolanız değiştirildi.');
    }

    private function ids(string $list): array
    {
        abort_unless(in_array($list, ['favorites', 'compare'], true), 404);
        if ($list === 'favorites' && Auth::check()) {
            return DB::table('favorites')->where('user_id', Auth::id())->pluck('product_id')->all();
        }

        return session($list, []);
    }

    public function toggle(Request $r, string $list, int $id)
    {
        $ids = $this->ids($list);
        $exists = in_array($id, $ids, true);
        if (! $exists) {
            abort_unless(DB::table('products')->where('active', true)->find($id), 404);
            if (count($ids) >= ($list === 'compare' ? 4 : 150)) {
                return back()->withErrors(['limit' => 'Liste sınırına ulaştınız. Önce bir ürünü kaldırın.']);
            }
        }
        if ($list === 'favorites' && Auth::check()) {
            $data = ['user_id' => Auth::id(), 'product_id' => $id];
            if ($exists) {
                DB::table('favorites')->where($data)->delete();
            } else {
                DB::table('favorites')->insertOrIgnore($data);
            }
        } else {
            session([$list => $exists ? array_values(array_diff($ids, [$id])) : [...$ids, $id]]);
        }

        return back()->with('ok', $exists ? 'Listeden kaldırıldı.' : 'Listeye eklendi.');
    }

    public function listing(string $list)
    {
        $products = DB::table('products')->where('active', true)->whereIn('id', $this->ids($list))->get();

        $specs = DB::table('specs')->whereIn('product_id', $products->pluck('id'))->get()->groupBy('name');
        foreach ($products as $product) {
            $product->effective = Catalog::price($product);
        }

        return view('listing', compact('products', 'list', 'specs'));
    }

    public function address(Request $r, ?int $id = null)
    {
        $q = DB::table('addresses')->where('user_id', $r->user()->id);
        if ($id) {
            $q->where('id', $id)->firstOrFail();
        }
        if ($r->isMethod('delete')) {
            abort_unless($id, 404);
            $q->delete();

            return redirect('/hesabim');
        }
        $cities = Checkout::cities();
        $data = $r->validate(['label' => 'required|string|max:80', 'city' => ['required', 'string', Rule::in(array_keys($cities))], 'district' => ['required', 'string', Rule::in($cities[(string) $r->string('city')] ?? [])], 'postal' => 'required|digits:5', 'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/D'], 'neighborhood' => 'required|string|max:150', 'address' => 'required|string|max:1000']);
        if ($id) {
            $q->update($data + ['updated_at' => now()]);
        } else {
            $q->insert($data + ['user_id' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }

        return redirect('/hesabim')->with('ok', 'Adres kaydedildi.');
    }
}
