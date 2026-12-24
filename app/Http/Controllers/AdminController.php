<?php

namespace App\Http\Controllers;

use App\Services\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController
{
    public function index(Request $r)
    {
        if (in_array($r->user()->role, ['Yönetici', 'Müşteri Destek Yetkilisi'])) {
            return redirect('/panel/talepler');
        }
        if ($r->user()->role === 'Ürün Yetkilisi') {
            return redirect('/panel/katalog');
        }
        if ($r->user()->role === 'Sipariş Yetkilisi') {
            return view('dispatch', ['orders' => DB::table('orders')->latest('id')->paginate(20)]);
        }
        abort_unless(in_array($r->user()->role, Finance::ROLES, true), 403);

        return view('panel', ['orders' => DB::table('orders')->latest('id')->paginate(20, ['*'], 'orders'), 'categories' => DB::table('categories')->get(), 'settings' => DB::table('settings')->find(1), 'banks' => DB::table('banks')->get(), 'logs' => DB::table('audit')->latest('id')->paginate(25), 'users' => DB::table('users')->whereIn('role', Finance::ROLES)->get()]);
    }

    public function save(Request $r)
    {
        $id = $r->user()->id;
        abort_unless($r->user()->role === 'Süper Yönetici', 403);
        $r->validate(['password' => 'required|current_password']);
        DB::transaction(function () use ($id, $r) {
            $s = DB::table('settings')->lockForUpdate()->find(1);
            Finance::close();
            switch ($r->input('op')) {
                case 'bank':
                    $bank = $r->validate(['bank' => 'required|string|max:100', 'holder' => 'required|string|max:150', 'iban' => 'required|string|max:40', 'verified' => 'accepted']);
                    unset($bank['verified']);
                    $bank['iban'] = Finance::iban($bank['iban']);
                    validator($bank, ['iban' => 'unique:banks'])->validate();
                    $n = DB::table('banks')->insertGetId($bank + ['approved' => true]);
                    Finance::audit($id, "Şirket hesabı doğrulandı #$n");
                    break;
                case 'revoke':
                    $n = $r->validate(['id' => 'required|integer|exists:banks,id'])['id'];
                    DB::table('banks')->where('id', $n)->update(['approved' => false]);
                    if ($s->bank_id == $n) {
                        DB::table('settings')->where('id', 1)->update(['bank_id' => null]);
                    }
                    Finance::audit($id, "Hesap devre dışı #$n");
                    break;
                case 'user':
                    $n = $r->validate(['id' => 'required|integer|exists:users,id'])['id'];
                    $fields = $r->validate(['phone' => ['nullable', 'regex:/^[1-9][0-9]{7,14}$/D', Rule::unique('users')->ignore((int) $n)]]);
                    DB::table('users')->whereIn('role', Finance::ROLES)->where('id', $n)->update($fields);
                    Finance::audit($id, "WhatsApp yetkisi güncellendi #$n");
                    break;
                case 'settings':
                    $fields = $r->validate(['title' => 'required|string|max:100', 'company' => 'required|string|max:200', 'tax' => 'required|string|max:100', 'mersis' => 'required|string|max:30', 'address' => 'required|string|max:250', 'phone' => 'nullable|string|max:25', 'email' => 'nullable|email|max:150', 'whatsapp' => 'nullable|digits_between:8,15', 'chat' => ['nullable', 'regex:/^[0-9-]{5,51}@g\.us$/D']]);
                    DB::table('settings')->where('id', 1)->update($fields);
                    Finance::audit($id, 'Firma ve grup ayarları güncellendi');
                    break;
                default:abort(422);
            }
        });

        return back()->with('ok', 'Kaydedildi. Bekleyen IBAN talepleri kapatıldı.');
    }
}
