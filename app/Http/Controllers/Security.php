<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Access;
use App\Services\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class Security
{
    const ROLES = ['Müşteri', 'Süper Yönetici', 'Yönetici', 'Sipariş Yetkilisi', 'Ürün Yetkilisi', 'Muhasebe Yetkilisi', 'Müşteri Destek Yetkilisi', 'Pazarlama Yetkilisi'];

    public function login(Request $r, Google2FA $otp)
    {
        $credentials = $r->validate(['email' => 'required|email|max:150', 'password' => 'required|string|max:128']);
        $r->validate(['otp' => 'nullable|string|max:24']);
        $authenticated = Auth::attemptWhen($credentials, function (User $user) use ($r, $otp) {
            if (! $user->otp_secret) {
                return true;
            }
            if (strlen((string) $r->otp) === 24) {
                return DB::transaction(function () use ($user, $r) {
                    if (! $this->consume($user, $r->otp)) {
                        return false;
                    }
                    Finance::audit($user->id, 'Kurtarma koduyla giriş');

                    return true;
                });
            }
            if (! preg_match('/^[0-9]{6}$/D', (string) $r->otp)) {
                return false;
            }
            $step = $otp->verifyKeyNewer(decrypt($user->otp_secret), $r->otp, $user->otp_step, 1);

            return $step !== false && DB::table('users')->where('id', $user->id)->where('otp_step', $user->otp_step)->update(['otp_step' => $step]) === 1;
        });
        if (! $authenticated) {
            return back()->withErrors(['email' => 'E-posta, parola veya doğrulama kodu geçersiz.']);
        }
        $r->session()->regenerate();
        Account::merge($r->user());

        return redirect($r->user()->role === 'Müşteri' ? '/hesabim' : '/panel');
    }

    private function consume(User $user, string $code): bool
    {
        return DB::table('recovery_codes')->where('user_id', $user->id)->where('digest', hash('sha256', $code))->delete() === 1;
    }

    public function otp(Request $r, Google2FA $otp)
    {
        $r->validate(['password' => 'required|current_password', 'otp' => 'nullable|string|max:24', 'action' => 'required|in:start,enable,disable']);
        $user = $r->user();
        if ($r->action === 'start') {
            abort_if($user->otp_secret, 409);
            session(['setup' => ['id' => $user->id, 'key' => $otp->generateSecretKey(32), 'expiry' => time() + 600]]);

            return redirect('/hesabim');
        }
        $enable = $r->action === 'enable';
        $setup = session('setup');
        if ($enable) {
            abort_unless(! $user->otp_secret && $setup && $setup['id'] === $user->id && $setup['expiry'] > time(), 409);
            $key = $setup['key'];
        } else {
            abort_unless($user->otp_secret, 409);
            $key = decrypt($user->otp_secret);
        }
        $recovery = ! $enable && strlen((string) $r->otp) === 24;
        $step = preg_match('/^[0-9]{6}$/D', (string) $r->otp) ? $otp->verifyKeyNewer($key, $r->otp, $user->otp_step ?? 0, 1) : false;
        if (! $step && ! $recovery) {
            throw ValidationException::withMessages(['otp' => 'Yeni bir doğrulama kodu girin.']);
        }
        $codes = $enable ? array_map(fn () => bin2hex(random_bytes(12)), range(1, 8)) : [];
        DB::transaction(function () use ($user, $step, $enable, $key, $r, $codes, $recovery) {
            if ($recovery && ! $this->consume($user, $r->otp)) {
                throw ValidationException::withMessages(['otp' => 'Kurtarma kodu geçersiz.']);
            }
            DB::table('recovery_codes')->where('user_id', $user->id)->delete();
            foreach ($codes as $code) {
                DB::table('recovery_codes')->insert(['user_id' => $user->id, 'digest' => hash('sha256', $code)]);
            }
            abort_unless(DB::table('users')->where('id', $user->id)->where('otp_step', $user->otp_step)->update(['otp_secret' => $enable ? encrypt($key) : null, 'otp_step' => $enable ? $step : null]), 409);
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $r->session()->getId())->delete();
            Finance::audit($user->id, $enable ? 'İki aşamalı doğrulama açıldı' : 'İki aşamalı doğrulama kapandı');
        });
        session()->forget('setup');
        if ($enable) {
            session()->flash('recovery', encrypt($codes));
        }
        $r->session()->regenerate();

        return back()->with('ok', 'Güvenlik ayarları güncellendi.');
    }

    public function roles(Request $r)
    {
        abort_unless($r->user()->role === 'Süper Yönetici', 403);
        if ($r->isMethod('get')) {
            $users = DB::table('users')->select('id', 'email', 'role', 'name', 'email_verified_at')->when($r->filled('email'), fn ($q) => $q->where('email', $r->email))->latest('id')->paginate(25);

            return view('roles', ['users' => $users, 'roles' => self::ROLES, 'permissions' => DB::table('role_permissions')->get()]);
        }
        $r->validate(['role' => ['required', Rule::in(self::ROLES)], 'id' => 'required|integer', 'password' => 'required|current_password']);
        abort_if($r->integer('id') === $r->user()->id, 403);
        DB::transaction(function () use ($r) {
            DB::table('settings')->lockForUpdate()->find(1);
            $target = DB::table('users')->lockForUpdate()->find($r->id);
            abort_unless($target, 404);
            if (! $target->email_verified_at && $r->role !== 'Müşteri') {
                throw ValidationException::withMessages(['role' => 'E-posta doğrulanmadan yetki verilemez.']);
            }
            DB::table('users')->where('id', $target->id)->update(['role' => $r->role, 'phone' => null, 'remember_token' => null]);
            DB::table('sessions')->where('user_id', $target->id)->delete();
            Finance::close();
            Finance::audit($r->user()->id, "Kullanıcı #$target->id · $target->role → $r->role");
        });

        return back()->with('ok', 'Yetki değişti. Kullanıcının finans bağlantısı kaldırıldı.');
    }

    public function permissions(Request $r)
    {
        abort_unless($r->user()->role === 'Süper Yönetici', 403);
        $r->validate(['role' => 'required|exists:role_permissions,role', 'password' => 'required|current_password', 'abilities' => 'nullable|array', 'abilities.*' => Rule::in(array_keys(Access::ABILITIES))]);
        $caps = array_values(array_unique($r->input('abilities', [])));
        if (in_array('quotes', $caps, true) && ! in_array('tickets', $caps, true)) {
            $caps[] = 'tickets';
        }
        DB::transaction(function () use ($r, $caps) {
            DB::table('role_permissions')->where('role', $r->role)->update(['abilities' => json_encode($caps)]);
            Finance::audit($r->user()->id, 'Rol yetkileri · '.$r->role.' · '.implode(', ', $caps));
        });

        return back()->with('ok', 'Yetkiler kaydedildi.');
    }
}
