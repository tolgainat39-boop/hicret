<?php

namespace App\Http\Controllers;

use App\Http\Requests\Checkout;
use App\Services\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class Operations
{
    public function index(Request $r)
    {
        abort_unless($r->user()->can('coupons'), 403);

        return view('operations', [
            'categories' => DB::table('categories')->orderBy('name')->get(),
            'brands' => DB::table('brands')->orderBy('name')->get(),
            'pages' => DB::table('pages')->orderBy('title')->get(),
            'coupons' => DB::table('coupons')->latest('id')->paginate(30),
            'shipping' => DB::table('shipping')->get(),
            'sales' => DB::table('orders')->where('status', 'Ödeme Onaylandı')->whereNotIn('delivery', ['İade Edildi', 'İptal Edildi'])->sum('total'),
            'pending' => DB::table('orders')->where('status', 'Dekont Yüklendi')->count(),
            'waiting' => DB::table('orders')->where('delivery', 'Beklemede')->where('status', 'Ödeme Bekleniyor')->count(),
        ]);
    }

    public function store(Request $r, string $type)
    {
        abort_unless($r->user()->role === 'Süper Yönetici' || ($type === 'coupons' && $r->user()->can('coupons')), 403);
        $data = match ($type) {
            'coupons' => $r->validate(['code' => 'required|alpha_dash:ascii|max:40|unique:coupons', 'type' => 'required|in:Yüzde,Sabit,Kargo', 'amount' => 'required|integer|min:0|max:'.($r->type === 'Yüzde' ? 100 : 9999999), 'minimum' => 'required|integer|min:0|max:99999999', 'remaining' => 'required|integer|min:1|max:1000000', 'starts' => 'required|date', 'ends' => 'required|date|after_or_equal:starts']),
            'shipping' => $r->validate(['name' => 'required|string|max:120', 'fee' => 'required|decimal:0,2|min:0|max:9999999', 'minimum' => 'required|integer|min:0|max:99999999']),
            'categories' => DB::table('categories')->orderBy('name')->get(),
            'brands' => DB::table('brands')->orderBy('name')->get(),
            'pages' => $r->validate(['title' => 'required|string|max:160', 'body' => 'required|string|max:50000', 'id' => 'nullable|integer|exists:pages,id']),
            default => abort(404)
        };
        if ($type === 'coupons') {
            $data += $r->validate(['sku' => 'nullable|string|exists:products,sku', 'category_id' => 'nullable|integer|exists:categories,id', 'brand' => 'nullable|string|exists:brands,name', 'customer_email' => 'nullable|email|max:150', 'per_user' => 'nullable|integer|min:1|max:100000', 'cap' => 'nullable|integer|min:1|max:99999999']);
            $data['automatic'] = $r->boolean('automatic');
            if ($data['automatic'] && ($r->boolean('combinable') || $r->boolean('first_order') || $r->filled('customer_email') || $r->filled('per_user'))) {
                return back()->withErrors(['automatic' => 'Otomatik kampanyalarda kişisel kısıt veya kupon birleştirme kullanılamaz.']);
            }
            $data['combinable'] = $r->boolean('combinable');
            if ($r->filled('bundle')) {
                $r->validate(['bundle' => 'string|max:1200']);
                $skus = array_values(array_unique(array_map('trim', explode(',', $r->bundle))));
                $found = DB::table('products')->whereIn('sku', $skus)->pluck('sku')->all();
                if (count($skus) < 2 || count($skus) > 20 || array_diff($skus, $found)) {
                    return back()->withErrors(['bundle' => 'Paket için 2–20 farklı geçerli SKU girin.']);
                }
                $data['bundle'] = json_encode($skus);
            }
            $data['first_order'] = $r->boolean('first_order');
            if (! empty($data['cap'])) {
                $data['cap'] *= 100;
            }
            $data['code'] = strtoupper($data['code']);
            if ($data['type'] === 'Sabit') {
                $data['amount'] *= 100;
            }
        }
        if (isset($data['minimum'])) {
            $data['minimum'] *= 100;
        }
        if ($type === 'shipping') {
            $data += $r->validate(['per_kg' => 'nullable|numeric|decimal:0,2|min:0|max:9999', 'city' => ['nullable', Rule::in(array_keys(Checkout::cities()))], 'eta' => 'nullable|string|max:140', 'tracking_url' => ['nullable', 'regex:~^https://[a-zA-Z0-9.-]+/[^ ]*\{code\}[^ ]*$~D', 'max:250']]);
            if ($r->filled('districts')) {
                $r->validate(['districts' => 'string|max:2000']);
                $districts = array_values(array_unique(array_map('trim', explode(',', $r->districts))));
                if (array_diff($districts, Checkout::cities()[$data['city'] ?? ''] ?? [])) {
                    return back()->withErrors(['districts' => 'İl ve ilçeleri kontrol edin.']);
                }
                $data['districts'] = implode(', ', $districts);
            }
            $data['per_kg'] = bcmul($data['per_kg'] ?? 0, '100', 0);
            $data['fee'] = bcmul($data['fee'], '100', 0);
        }
        DB::transaction(function () use ($r, $data, $type) {
            if ($type === 'pages') {
                $data += $r->validate(['topic' => 'nullable|string|max:100', 'seo_title' => 'nullable|string|max:150', 'meta' => 'nullable|string|max:250']);
                $r->validate(['position' => 'nullable|integer|min:0|max:999']);
                $data['position'] = $r->integer('position');
                foreach (['show_menu', 'show_footer', 'noindex'] as $flag) {
                    $data[$flag] = $r->boolean($flag);
                }
                if (! empty($data['id']) && DB::table('pages')->where('id', $data['id'])->whereIn('slug', ['mesafeli-satis', 'on-bilgilendirme'])->exists()) {
                    $data['topic'] = null;
                }
                $data['published'] = $r->boolean('published');
                if ($data['published'] && str_contains($data['body'], '{tasiyici}')) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['body'=>'Yayımlamadan önce {tasiyici} alanını anlaşmalı iade taşıyıcısının adıyla değiştirin.']);
                }
                $data['updated_at'] = now();
                if (! empty($data['id'])) {
                    $id = $data['id'];
                    unset($data['id']);
                    DB::table('pages')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('pages')->insertGetId($data + ['slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(6)), 'created_at' => now()]);
                }
            } else {
                $id = DB::table($type)->insertGetId($data);
            }
            Finance::audit($r->user()->id, "Kaydedildi $type #$id");
        });

        return back()->with('ok', 'Kaydedildi.');
    }

    public function toggle(Request $r, string $type, int $id)
    {
        abort_unless(($r->user()->role === 'Süper Yönetici' || ($type === 'coupons' && $r->user()->can('coupons'))) && in_array($type, ['shipping', 'coupons'], true), 403);
        DB::table($type)->where('id', $id)->update(['active' => $r->boolean('active')]);
        Finance::audit($r->user()->id, "Durum değişti $type #$id");

        return back();
    }
}
