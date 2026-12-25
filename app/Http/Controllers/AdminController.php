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
        $u = $r->user();
        $orders = DB::table('orders')->when($r->filled('status'), fn ($q) => $q->where('status', $r->string('status')->toString()))->when($r->filled('delivery'), fn ($q) => $q->where('delivery', $r->string('delivery')->toString()))->when($r->filled('number'), fn ($q) => $q->where('id', $r->integer('number')))->latest('id');
        if ($r->boolean('incele')) {
            $orders->whereIn('status', ['Dekont Yüklendi', 'Ödeme İnceleniyor']);
        }
        if (! $u->can('payment') && ! in_array($u->role, Finance::ROLES, true)) {
            if ($u->can('shipping')) {
                return view('dispatch', ['orders' => $orders->paginate(20)->withQueryString()]);
            }
            if ($u->can('inventory')) {
                return redirect('/panel/katalog');
            }
            if ($u->can('tickets')) {
                return redirect('/panel/talepler');
            }
            if ($u->can('coupons')) {
                return redirect('/panel/isletme');
            }
            abort(403);
        }
        $finance = in_array($u->role, Finance::ROLES, true);

        return view('panel', [
            'orders' => $u->can('payment') ? $orders->paginate(20, ['*'], 'orders')->withQueryString() : null,
            'settings' => DB::table('settings')->find(1),
            'banks' => $finance ? DB::table('banks')->get() : collect(),
            'logs' => $finance ? DB::table('audit')->latest('id')->paginate(25) : null,
            'users' => DB::table('users')->whereIn('role', Finance::ROLES)->get(),
            'income' => DB::table('orders')->whereDate('created_at', today())->where('status', 'Ödeme Onaylandı')->where('delivery', '!=', 'İade Edildi')->sum('total'),
            'payments' => DB::table('orders')->whereIn('status', ['Ödeme İnceleniyor', 'Dekont Yüklendi'])->count(),
            'open' => DB::table('orders')->where('status', 'Ödeme Bekleniyor')->where('delivery', 'Beklemede')->count(),
            'critical' => DB::table('products')->where('active', true)->whereColumn('stock', '<=', 'threshold')->count(),
        ]);
    }

    public function save(Request $r)
    {
        $id = $r->user()->id;
        abort_unless($r->user()->role === 'Süper Yönetici', 403);
        $r->validate(['password' => 'sometimes|required|current_password']);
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
