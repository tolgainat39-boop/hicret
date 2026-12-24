<?php

namespace App\Http\Controllers;

use App\Http\Requests\Checkout;
use App\Services\Finance;
use App\Services\Fulfillment;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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

        $coupon = session('coupon');
        $shipping = (int) session('shipping', 0);
        $fee = $discount = 0;
        $warnings = [];
        $method = 'Depodan teslim';
        if ($shipping) {
            $q = DB::table('shipping')->where('active', true)->where('minimum', '<=', $total);
            $m = ($lock ? $q->lockForUpdate() : $q)->find($shipping);
            if (! $m) {
                $warnings[] = 'Teslimat yöntemi uygun değil.';
            } else {
                $fee = $m->fee;
                $method = $m->name;
            }
        }
        if ($coupon) {
            $q = DB::table('coupons')->where('code', $coupon)->where('remaining', '>', 0)->where('active', true)->where('minimum', '<=', $total)->where('starts', '<=', today()->toDateString())->where('ends', '>=', today()->toDateString());
            $c = ($lock ? $q->lockForUpdate() : $q)->first();
            if (! $c) {
                $warnings[] = 'Kupon geçersiz veya bu sepete uygun değil.';
            } else {
                $discount = match ($c->type) {
                    'Yüzde' => intdiv($total * $c->amount, 100),
                    'Kargo' => $fee,
                    default => min($total, $c->amount)
                };
            }
        }
        $subtotal = $total;
        $total = $subtotal + $fee - $discount;
        $q = DB::table('pages')->whereIn('slug', ['mesafeli-satis', 'on-bilgilendirme'])->where('published', true)->orderBy('id');
        $terms = ($lock ? $q->lockForUpdate() : $q)->get(['title', 'body', 'slug'])->all();
        if (count($terms) !== 2) {
            $warnings[] = 'Satış sözleşmesi ve ön bilgilendirme yayımlandıktan sonra sipariş alınacaktır.';
        }

        return compact('items', 'subtotal', 'total', 'fee', 'discount', 'coupon', 'method', 'shipping', 'warnings', 'terms');
    }

    public function options(Request $r)
    {
        $v = $r->validate(['coupon' => 'nullable|string|max:40', 'shipping' => 'required|integer|min:0']);
        session(['coupon' => strtoupper($v['coupon'] ?? ''), 'shipping' => (int) $v['shipping']]);

        return redirect('/sepet');
    }

    public function cart()
    {
        $summary = $this->summary();
        $review = hash('sha256', json_encode($summary));
        if (session('review') !== $review || ! session('checkout_id')) {
            session(['review' => $review, 'checkout_id' => bin2hex(random_bytes(24))]);
        }

        return view('cart', $summary + ['cities' => Checkout::cities(), 'methods' => DB::table('shipping')->where('active', true)->get()]);
    }

    public function order(Checkout $r)
    {
        $data = $r->validated();
        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($data, $token, $r) {
            $s = DB::table('settings')->lockForUpdate()->find(1);
            if (! hash_equals((string) session('checkout_id'), $data['checkout_id']) || DB::table('orders')->where('checkout_id', $data['checkout_id'])->exists()) {
                throw ValidationException::withMessages(['cart' => 'Sipariş zaten alındı veya sepet yenilendi.']);
            }
            $summary = $this->summary(true);
            if (! $s->bank_id || ! DB::table('banks')->where('approved', true)->find($s->bank_id)) {
                throw ValidationException::withMessages(['bank' => 'Ödeme hesabı henüz aktif değil.']);
            }
            if (! $summary['items'] || $summary['warnings'] || session('review') !== hash('sha256', json_encode($summary))) {
                throw ValidationException::withMessages(['cart' => 'Sepet veya satış koşulları değişti. Yeniden kontrol edin.']);
            }
            $base = ['customer', 'phone', 'email', 'address', 'checkout_id'];
            if ($r->user() && $r->user()->email !== $data['email']) {
                throw ValidationException::withMessages(['email' => 'Hesabınızdaki e-posta adresini kullanın.']);
            }
            $details = Arr::except($data, $base) + Arr::only($summary, ['method', 'terms']);
            if ($summary['coupon']) {
                DB::table('coupons')->where('code', $summary['coupon'])->decrement('remaining');
            }
            $id = DB::table('orders')->insertGetId(Arr::only($data, $base) + Arr::only($summary, ['fee', 'discount', 'total', 'coupon']) + [
                'user_id' => $r->user()?->id, 'details' => json_encode($details), 'token' => hash('sha256', $token), 'access' => encrypt($token), 'bank_id' => $s->bank_id, 'items' => json_encode($summary['items']), 'created_at' => now(), 'updated_at' => now(),
            ]);
            Fulfillment::move($id, $summary['items'], -1, 'Sipariş rezervasyonu');
            Fulfillment::record($id, null, 'Ödeme Bekleniyor');
        }, 3);
        session()->forget(['cart', 'review', 'coupon', 'shipping', 'checkout_id']);

        return redirect('/siparis/'.$token);
    }

    public function deliver(Request $r, int $id)
    {
        abort_unless(in_array($r->user()->role, ['Süper Yönetici', 'Sipariş Yetkilisi'], true), 403);
        $fields = $r->validate(['delivery' => 'required|string', 'carrier' => 'required_if:delivery,Kargoya Verildi|nullable|string|max:100', 'tracking' => 'required_if:delivery,Kargoya Verildi|nullable|string|max:100', 'note' => 'nullable|string|max:500', 'password' => 'required|current_password']);
        Fulfillment::advance($id, $fields, $r->user()->id);

        return back()->with('ok', 'Sipariş güncellendi.');
    }

    public function track(Request $r, string $token)
    {
        $o = DB::table('orders')->where('token', hash('sha256', $token))->first();
        abort_unless($o, 404);
        if ($r->isMethod('post')) {
            $r->validate(['receipt' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:8192']);
            $path = $r->file('receipt')->store('receipts', 'local');
            abort_unless($path, 500);
            try {
                DB::transaction(function () use ($o, $path) {
                    $current = DB::table('orders')->lockForUpdate()->find($o->id);
                    abort_unless($current->delivery === 'Beklemede' && in_array($current->status, ['Ödeme Bekleniyor', 'Ödeme Reddedildi']), 409);
                    DB::table('orders')->where('id', $o->id)->update(['receipt' => $path, 'status' => 'Dekont Yüklendi', 'updated_at' => now(), 'reason' => null]);
                    Fulfillment::record($o->id, $current->status, 'Dekont Yüklendi');
                });
            } catch (\Throwable $e) {
                if (! DB::table('orders')->where('receipt', $path)->exists()) {
                    \Storage::disk('local')->delete($path);
                }
                throw $e;
            }

            return redirect('/siparis/'.$token)->with('ok', 'Dekont yüklendi. Banka doğrulaması bekleniyor.');

        }
        if ($r->has('download')) {
            abort_unless($o->receipt, 404);

            return \Storage::disk('local')->download($o->receipt, null, ['Cache-Control' => 'private, no-store']);
        }
        $events = DB::table('order_events')->where('order_id', $o->id)->orderBy('id')->get();
        $bank = DB::table('banks')->where('approved', true)->find($o->bank_id);

        return response()->view('track', compact('o', 'bank', 'events'))->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex']);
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
            Fulfillment::record($id,'Dekont Yüklendi',$status,$r->user()->id,$r->reason);
            Finance::audit($r->user()->id,"Sipariş #$id · $status");
        });

        return back();
    }
}
