<?php

namespace App\Http\Controllers;

use App\Services\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Shop
{
    public function catalog(Request $r)
    {
        $categories = DB::table('categories')->get();
        $q = DB::table('products')->where('active', true);
        if ($r->filled('category')) {
            $ids = [$categories->firstWhere('slug', $r->string('category')->toString())->id ?? 0];
            do {
                $count = count($ids);
                $ids = array_unique(array_merge($ids, $categories->whereIn('parent_id', $ids)->pluck('id')->all()));
            } while (count($ids) > $count);
            $q->whereIn('category_id', $ids);
        }
        if ($r->filled('q')) {
            $term = '%'.$r->string('q').'%';
            $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('brand', 'like', $term));
        }
        if ($r->filled('stock')) {
            $q->where('stock', '>', 0);
        }
        $products = $q->orderBy(...match ($r->sort) {
            'low' => ['price', 'asc'],'high' => ['price', 'desc'],default => ['id', 'desc']
        })->paginate(16)->withQueryString();

        return view('home', compact('categories', 'products'));
    }

    public function add(Request $r)
    {
        $v = $r->validate(['id' => 'required|integer|min:1', 'qty' => 'required|integer|min:0|max:10000']);
        $p = DB::table('products')->where('active', true)->find($v['id']);
        abort_unless($p, 404);
        $cart = session('cart', []);
        $n = (int) $v['qty'];
        if ($r->boolean('add')) {
            $n += $cart[$p->id] ?? 0;
        }
        if ($n > $p->stock) {
            return back()->withErrors(['qty' => 'Yeterli stok bulunmuyor.']);
        }
        if ($n) {
            $cart[$p->id] = $n;
        } else {
            unset($cart[$p->id]);
        }
        session(['cart' => $cart]);

        return redirect('/sepet');
    }

    private function summary(bool $lock = false): array
    {
        $cart = session('cart', []);
        $q = DB::table('products')->whereIn('id', array_keys($cart))->orderBy('id');
        $items = [];
        $total = 0;
        foreach (($lock ? $q->lockForUpdate() : $q)->get() as $p) {
            $qty = $cart[$p->id];
            if ($lock && (! $p->active || $p->stock < $qty)) {
                throw ValidationException::withMessages(['cart' => 'Stok değişti. Sepeti kontrol edin.']);
            }
            $items[] = ['id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'price' => $p->price, 'qty' => $qty, 'vat' => $p->vat];
            $total += $qty * $p->price;
        }

        return compact('items', 'total');
    }

    public function cart()
    {
        $summary = $this->summary();
        session(['review' => hash('sha256', json_encode($summary))]);

        return view('cart', $summary);
    }

    public function order(Request $r)
    {
        $data = $r->validate(['customer' => 'required|string|max:120', 'email' => 'required|email|max:150', 'phone' => 'required|string|max:25', 'address' => 'required|string|max:1000']);
        $r->validate(['accepted' => 'accepted']);
        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($data, $token) {
            $s = DB::table('settings')->lockForUpdate()->find(1);
            $summary = $this->summary(true);
            if (! $s->bank_id || ! DB::table('banks')->where('approved', true)->find($s->bank_id)) {
                throw ValidationException::withMessages(['bank' => 'Ödeme hesabı henüz aktif değil.']);
            }
            if (! $summary['items'] || session('review') !== hash('sha256', json_encode($summary))) {
                throw ValidationException::withMessages(['cart' => 'Sepet değişti. Yeniden kontrol edin.']);
            }
            foreach ($summary['items'] as $i) {
                DB::table('products')->where('id', $i['id'])->decrement('stock', $i['qty']);
            }
            DB::table('orders')->insert($data + ['token' => hash('sha256', $token), 'bank_id' => $s->bank_id, 'items' => json_encode($summary['items']), 'total' => $summary['total'], 'created_at' => now(), 'updated_at' => now()]);
        });
        session()->forget(['cart', 'review']);

        return redirect('/siparis/'.$token);
    }

    public function track(Request $r, string $token)
    {
        $o = DB::table('orders')->where('token', hash('sha256', $token))->first();
        abort_unless($o, 404);
        if ($r->isMethod('post')) {
            $r->validate(['receipt' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:8192']);
            $path = $r->file('receipt')->store('receipts', 'local');
            abort_unless($path, 500);
            $updated = DB::table('orders')->where('id', $o->id)->whereIn('status', ['Ödeme Bekleniyor', 'Ödeme Reddedildi'])->update(['receipt' => $path, 'status' => 'Dekont Yüklendi', 'updated_at' => now(), 'reason' => null]);
            if (! $updated) {
                \Storage::disk('local')->delete($path);
                abort(409);
            }

            return back();
        }
        $bank = DB::table('banks')->where('approved', true)->find($o->bank_id);

        return response()->view('track', compact('o', 'bank'))->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex']);
    }

    public function product(Request $r)
    {
        abort_unless($r->user()->role === 'Süper Yönetici', 403);
        $data = $r->validate(['name' => 'required|string|max:140', 'brand' => 'required|string|max:80', 'sku' => 'required|alpha_dash:ascii|max:60|unique:products', 'description' => 'required|string|max:10000', 'category_id' => 'required|integer|exists:categories,id', 'price' => 'required|decimal:0,2|min:0.01|max:99999999', 'stock' => 'required|integer|min:0|max:1000000', 'vat' => 'required|integer|min:0|max:100', 'photo' => 'required|image|mimes:jpg,png,webp|max:4096']);
        $data['photo'] = $r->file('photo')->store('products', 'public');
        abort_unless($data['photo'], 500);
        $data['slug'] = Str::slug($data['name']).'-'.bin2hex(random_bytes(4));
        $data['price'] = bcmul($data['price'], '100', 0);
        $id = DB::table('products')->insertGetId($data);
        Finance::audit($r->user()->id, "Ürün eklendi #$id");

        return back()->with('ok', 'Ürün yayımlandı.');
    }

    public function review(Request $r, int $id)
    {
        abort_unless(in_array($r->user()->role, Finance::ROLES, true), 403);
        $o = DB::table('orders')->find($id);
        abort_unless($o && $o->receipt, 404);
        if ($r->isMethod('get')) {
            return \Storage::disk('local')->download($o->receipt);
        }
        $r->validate(['password' => 'required|current_password', 'decision' => 'required|in:approve,reject', 'reason' => 'nullable|required_if:decision,reject|string|max:500']);
        DB::transaction(function () use ($r, $id) {
            $status = $r->decision === 'approve' ? 'Ödeme Onaylandı' : 'Ödeme Reddedildi';
            abort_unless(DB::table('orders')->where('id', $id)->where('status', 'Dekont Yüklendi')->update(['status' => $status, 'reason' => $r->reason, 'updated_at' => now()]), 409);
            Finance::audit($r->user()->id,"Sipariş #$id · $status");
        });

        return back();
    }
}
