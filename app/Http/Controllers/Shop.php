<?php

namespace App\Http\Controllers;

use App\Http\Requests\Checkout;
use App\Services\Catalog;
use App\Services\Communications;
use App\Services\Coupon;
use App\Services\Finance;
use App\Services\Fulfillment;
use App\Services\Offer;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Shop
{
    public function catalog(Request $r)
    {
        $r->validate(['category' => 'nullable|string|max:150']);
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
        $r->validate(['category' => 'nullable|string|max:150', 'brand' => 'nullable|string|max:120', 'q' => 'nullable|string|max:100', 'spec' => 'nullable|array|max:30', 'spec.*' => 'nullable|string|max:150', 'min' => 'nullable|numeric|min:0|max:99999999', 'max' => 'nullable|numeric|min:0|max:99999999']);
        $brands = DB::table('brands')->orderBy('name')->get();
        $specs = DB::table('specs')->whereIn('product_id', (clone $q)->select('id'))->select('name', 'value')->distinct()->orderBy('name')->get()->groupBy('name');
        foreach (($r->input('spec') ?? []) as $hash => $value) {
            if ($value === null) {
                continue;
            }
            $name = $specs->keys()->first(fn ($name) => md5($name) === $hash);
            if (! $name) {
                continue;
            }
            $q->whereIn('id', DB::table('specs')->select('product_id')->where(compact('name', 'value')));
        }
        if ($r->filled('brand')) {
            $q->where('brand', $r->brand);
        }
        if ($r->filled('q')) {
            Catalog::search($q, $r->q);
        }
        if ($r->filled('stock')) {
            $q->where('stock', '>', 0);
        }
        $price = Catalog::priceSql();
        if ($r->boolean('sale')) {
            $q->whereRaw("$price < price");
        }
        if ($r->filled('min')) {
            $q->whereRaw("$price >= ?", [round($r->min * 100)]);
        }
        if ($r->filled('max')) {
            $q->whereRaw("$price <= ?", [round($r->max * 100)]);
        }
        $products = $q->orderByRaw(match ($r->sort) {
            'low' => "$price ASC",'high' => "$price DESC",'popular' => 'views DESC','new' => 'id DESC',default => 'featured DESC'
        })->orderByDesc('id')->paginate(16)->appends($r->except(match (true) {
            $r->is('kategori/*') => ['category', 'page'],
            $r->is('marka/*') => ['brand', 'page'],
            default => ['page'],
        }));
        $highlights = DB::table('specs')->whereIn('product_id', $products->pluck('id'))->get()->groupBy('product_id');

        return view('home', compact('categories', 'products', 'brands', 'specs', 'highlights'));
    }

    public function suggestions(Request $r)
    {
        $r->validate(['q' => 'required|string|min:2|max:100']);

        return Catalog::search(DB::table('products')->where('active', true), $r->q)->limit(6)->get()->map(fn ($p) => ['name' => $p->name, 'slug' => $p->slug, 'photo' => $p->photo, 'price' => number_format(Catalog::price($p) / 100, 2, ',', '.').' ₺']);
    }

    public function detail(string $slug)
    {
        $q = DB::table('products')->where('active', true);
        $p = (clone $q)->where('slug', $slug)->firstOrFail();
        DB::table('products')->where('id', $p->id)->increment('views');
        $variants = $p->family ? (clone $q)->where('family', $p->family)->where('brand', $p->brand)->get() : collect();
        $photos = DB::table('photos')->where('product_id', $p->id)->pluck('path')->prepend($p->photo);
        $specs = DB::table('specs')->where('product_id', $p->id)->get();
        $category = DB::table('categories')->find($p->category_id);
        $related = (clone $q)->where('id', '!=', $p->id)->where('category_id', $p->category_id)->limit(4)->get();
        $recent = (clone $q)->where('id', '!=', $p->id)->whereIn('id', session('recent', []))->get();
        session(['recent' => array_slice(array_unique([$p->id, ...session('recent', [])]), 0, 6)]);
        $contact = DB::table('settings')->value('whatsapp');

        $accessories = (clone $q)->whereIn('id', DB::table('accessories')->where('product_id', $p->id)->select('accessory_id'))->get();
        $reviews = DB::table('reviews')->join('users', 'users.id', '=', 'reviews.user_id')->where('product_id', $p->id)->where('state', 'Yayında')->select('reviews.*', 'users.name')->latest('reviews.id')->paginate(10);

        $rating = DB::table('reviews')->where('product_id', $p->id)->where('state', 'Yayında')->avg('rating');

        return view('product', compact('rating', 'accessories', 'reviews', 'p', 'specs', 'variants', 'photos', 'category', 'related', 'recent', 'contact'));
    }

    public function add(Request $r)
    {
        if (session('offer') && $r->integer('qty') !== 0) {
            return back()->withErrors(['cart' => 'Teklif sepetindeki adet değiştirilemez. Önce teklif satırını kaldırın.']);
        }
        $v = $r->validate(['id' => 'required|integer|min:1', 'qty' => 'required|integer|min:0|max:10000']);
        if (! $v['qty']) {
            if (session('offer') && isset(session('cart', [])[$v['id']])) {
                session()->forget(['offer', 'cart', 'review', 'checkout_id']);
            }
            session()->forget('draft');
            session()->forget('cart.'.$v['id']);
            Communications::basket();

            return redirect('/sepet');
        }
        $p = DB::table('products')->where('active', true)->where('purchasable', true)->find($v['id']);
        abort_unless($p, 404);
        $cart = session('cart', []);
        $n = (int) $v['qty'];
        if ($r->boolean('add')) {
            $n += $cart[$p->id] ?? 0;
        }
        if ($n < $p->minimum || $n > $p->maximum) {
            return back()->withErrors(['qty' => 'Sipariş adedi izin verilen aralığın dışında.']);
        }         if ($n > $p->stock) {
            return back()->withErrors(['qty' => 'Yeterli stok bulunmuyor.']);
        }
        if ($n) {
            $cart[$p->id] = $n;
        } else {
            unset($cart[$p->id]);
        }
        session()->forget('draft');
        session(['cart' => $cart]);
        Communications::basket();

        return redirect('/sepet');
    }

    private function summary(bool $lock = false): array
    {
        $cart = session('cart', []);
        $q = DB::table('products')->whereIn('id', array_keys($cart))->orderBy('id');
        $offer = session('offer');
        $query = DB::table('inquiries')->where('state', 'Teklif Hazır')->where('expires', '>=', today()->toDateString());
        $deal = $offer ? ($lock ? $query->lockForUpdate() : $query)->find($offer) : null;
        $lines = $deal ? Offer::lines($deal) : [];
        $byId = array_column($lines, null, 'id');
        if ($deal && $cart !== array_column($lines, 'qty', 'id')) {
            $deal = null;
        }
        $kg = 0;
        $unknownWeight = false;
        $surcharge = 0;
        $region = $districts = null;
        $trackingUrl = null;
        $items = [];
        $total = 0;
        foreach (($lock ? $q->lockForUpdate() : $q)->get() as $p) {
            $qty = $cart[$p->id];
            $line = $deal ? $byId[$p->id] : null;
            if ($line && ($line['sku'] !== $p->sku || $line['vat'] !== $p->vat || $line['variant'] !== $p->variant)) {
                $offerChanged = true;
            }
            if ($lock && (! $p->active || $p->stock < $qty || (! $deal && (! $p->purchasable || $qty < $p->minimum || $qty > $p->maximum)))) {
                throw ValidationException::withMessages(['cart' => 'Stok değişti. Sepeti kontrol edin.']);
            }
            $unknownWeight = $unknownWeight || ! $p->kg;
            $kg += (int) bcmul($p->kg ?? 0, '1000', 0) * $qty;
            $surcharge += $p->surcharge * $qty;
            $items[] = ['model' => $p->model, 'variant' => $p->variant, 'photo' => $p->photo, 'id' => $p->id, 'name' => $line['name'] ?? $p->name, 'sku' => $p->sku, 'brand' => $p->brand, 'category_id' => $p->category_id, 'price' => $line['unit'] ?? Catalog::price($p), 'qty' => $qty, 'vat' => $p->vat];
            $total += $qty * ($line['unit'] ?? Catalog::price($p));
        }

        $coupon = session('coupon');
        $shipping = (int) session('shipping', 0);
        $fee = $discount = 0;
        $warnings = [];
        if (! empty($offerChanged) || count($items) !== count($cart)) {
            $warnings[] = 'Teklifteki ürün bilgileri değişti. Lütfen yeni teklif isteyin.';
        }
        $method = 'Depodan teslim';
        if ($shipping) {
            $q = DB::table('shipping')->where('active', true)->where('minimum', '<=', $total);
            $m = ($lock ? $q->lockForUpdate() : $q)->find($shipping);
            if (! $m) {
                $warnings[] = 'Teslimat yöntemi uygun değil.';
            } else {
                if ($unknownWeight && $m->per_kg) {
                    $warnings[] = 'Ürünün ağırlığı eksik. Farklı bir teslimat yöntemi seçin.';
                }
                $fee = $m->fee + $surcharge + intdiv($kg + 999, 1000) * $m->per_kg;
                $region = $m->city;
                $districts = $m->districts;
                $trackingUrl = $m->tracking_url;
                $method = $m->name;
            }
        }
        $automatic = false;
        $available = DB::table('coupons')->where('remaining', '>', 0)->where('active', true)->where('minimum', '<=', $total)->where('starts', '<=', today()->toDateString())->where('ends', '>=', today()->toDateString())->orderBy('id');
        if ($lock) {
            $available->lockForUpdate();
        }
        if (! $offer && $items && ! strlen((string) $coupon)) {
            foreach ($available->where('automatic', true)->get() as $candidate) {
                $saving = Coupon::discount($candidate, $items, $fee);
                if ($saving > $discount && $saving < $total + $fee) {
                    $automatic = true;
                    $discount = $saving;
                    $coupon = $candidate->code;
                }
            }
        } elseif (strlen((string) $coupon)) {
            $codes = explode(',', $coupon);
            $rules = $available->where('automatic', false)->whereIn('code', $codes)->get();
            $used = [];
            $freight = $fee;
            if (count($codes) !== $rules->count() || (count($codes) > 1 && $rules->contains(fn ($c) => ! $c->combinable))) {
                $warnings[] = 'Kupon geçersiz veya birlikte kullanılamaz.';
            } else {
                foreach ($rules as $c) {
                    $part = Coupon::discount($c, $items, $freight, $used);
                    if (! $part) {
                        $warnings[] = 'Kupon ürün veya doğrulanmış hesap koşullarını karşılamıyor.';
                        $discount = 0;
                        break;
                    }
                    if ($c->type === 'Kargo') {
                        $freight -= $part;
                    }
                    $discount += $part;
                }
            }
        }
        if ($offer) {
            if (! $deal) {
                $warnings[] = 'Teklif artık geçerli değil. Satırı kaldırın.';
            } else {
                $discount = $deal->discount;
                $fee = $deal->fee;
                $method = 'Teklif nakliyesi · '.$deal->city;
            }
        }
        $subtotal = $total;
        $total = $subtotal + $fee - $discount;
        $q = DB::table('pages')->whereIn('slug', ['mesafeli-satis', 'on-bilgilendirme'])->where('published', true)->orderBy('id');
        $terms = ($lock ? $q->lockForUpdate() : $q)->get(['title', 'body', 'slug'])->all();
        if ($terms) {
            $seller = \App\Services\SiteContent::seller(DB::table('settings')->find(1));
            foreach ($terms as $term) {
                $term->body = str_replace('## ', '', $term->body)."\n\nSatıcı\n".$seller;
            }
        }
        if (count($terms) !== 2) {
            $warnings[] = 'Satış sözleşmesi ve ön bilgilendirme yayımlandıktan sonra sipariş alınacaktır.';
        }

        return compact('automatic', 'districts', 'region', 'trackingUrl', 'offer', 'items', 'subtotal', 'total', 'fee', 'discount', 'coupon', 'method', 'shipping', 'warnings', 'terms');
    }

    public function options(Request $r)
    {
        abort_if(session('offer'), 409);
        $v = $r->validate(['coupon' => ['nullable', 'string', 'max:220', 'regex:/^[A-Za-z0-9_-]{1,40}(?:, *[A-Za-z0-9_-]{1,40}){0,4}$/D'], 'shipping' => 'required|integer|min:0']);
        session(['coupon' => strtoupper(str_replace(' ', '', $v['coupon'] ?? '')), 'shipping' => (int) $v['shipping']]);

        return redirect('/sepet');
    }

    public function cart()
    {
        $summary = $this->summary();
        $review = hash('sha256', json_encode($summary));
        if (session('review') !== $review || ! session('checkout_id')) {
            session(['review' => $review, 'checkout_id' => bin2hex(random_bytes(24))]);
        }

        return view('cart', $summary + ['addresses' => auth()->check() ? DB::table('addresses')->where('user_id', auth()->id())->get() : collect(), 'cities' => Checkout::cities(), 'methods' => DB::table('shipping')->where('active', true)->get()]);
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
            if (! $s->sales_enabled || (! $s->guest_orders && ! $r->user())) {
                throw ValidationException::withMessages(['cart' => 'Sipariş alımı kapalı veya üye girişi gerekiyor.']);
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
            if ($summary['districts'] && ! in_array($data['district'], explode(', ', $summary['districts']), true)) {
                throw ValidationException::withMessages(['shipping' => 'Bu teslimat yöntemi seçilen ilçeye hizmet vermiyor.']);
            }
            if ($summary['region'] && $summary['region'] !== $data['city']) {
                throw ValidationException::withMessages(['shipping' => 'Bu yöntem yalnızca '.$summary['region'].' için geçerlidir.']);
            }
            $details = Arr::except($data, $base) + Arr::only($summary, ['method', 'terms', 'trackingUrl']);
            if (strlen((string) $summary['coupon'])) {
                DB::table('coupons')->whereIn('code', explode(',', $summary['coupon']))->decrement('remaining');
            }
            $id = DB::table('orders')->insertGetId(Arr::only($data, $base) + Arr::only($summary, ['fee', 'discount', 'total', 'coupon']) + [
                'user_id' => $r->user()?->id, 'details' => json_encode($details), 'token' => hash('sha256', $token), 'access' => encrypt($token), 'bank_id' => $s->bank_id, 'items' => json_encode($summary['items']), 'created_at' => now(), 'updated_at' => now(),
            ]);
            if (strlen((string) $summary['coupon'])) {
                foreach (explode(',', $summary['coupon']) as $code) {
                    DB::table('order_coupons')->insert(['order_id' => $id, 'code' => $code]);
                }
            }
            if ($summary['offer']) {
                $item = DB::table('inquiries')->find($summary['offer']);
                if ($data['city'] !== $item->city || strcasecmp($data['email'], $item->email) !== 0) {
                    throw ValidationException::withMessages(['offer' => 'Teklifteki il ve e-posta ile devam edin.']);
                }
                DB::table('inquiries')->where('id', $item->id)->update(['state' => 'Siparişe Dönüştü', 'order_id' => $id, 'updated_at' => now()]);
            }
            if (session('draft')) {
                $draft = DB::table('drafts')->whereNull('order_id')->where('created_at', '>=', now()->subDay())->lockForUpdate()->find(session('draft'));
                if (! $draft || strcasecmp($data['email'], $draft->email) !== 0 || json_decode($draft->items, true) !== session('cart')) {
                    throw ValidationException::withMessages(['draft' => 'Sipariş taslağı geçersiz veya süresi dolmuş.']);
                }
                DB::table('drafts')->where('id', $draft->id)->update(['order_id' => $id]);
                Finance::audit($draft->actor, "Taslak #$draft->id siparişe dönüştü #$id");
            }
            Fulfillment::move($id, $summary['items'], -1, 'Sipariş rezervasyonu');
            Fulfillment::record($id, null, 'Ödeme Bekleniyor');
        }, 3);
        session()->forget(['draft', 'offer', 'cart', 'review', 'coupon', 'shipping', 'checkout_id']);

        Communications::basket();

        return redirect('/siparis/'.$token);
    }

    public function deliver(Request $r, int $id)
    {
        abort_unless($r->user()->can('shipping'), 403);
        $fields = $r->validate(['delivery' => 'required|string', 'carrier' => 'required_if:delivery,Kargoya Verildi|nullable|string|max:100', 'tracking' => 'required_if:delivery,Kargoya Verildi|nullable|string|max:100', 'note' => 'nullable|string|max:500']);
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
                    if ($current->receipt) {
                        DB::table('rejected_receipts')->insert(['order_id' => $current->id, 'path' => $current->receipt, 'reason' => $current->reason, 'rejected_at' => $current->updated_at]);
                    }
                    DB::table('orders')->where('id', $o->id)->update(['receipt' => $path, 'status' => 'Dekont Yüklendi', 'updated_at' => now(), 'reason' => null]);
                    Fulfillment::record($o->id, $current->status, 'Dekont Yüklendi');
                });
            } catch (\Throwable $e) {
                if (! DB::table('orders')->where('receipt', $path)->exists()) {
                    \Storage::disk('local')->delete($path);
                }
                throw $e;
            }

            if ($r->expectsJson()) {
                session()->flash('ok', 'Dekont yüklendi. Banka doğrulaması bekleniyor.');

                return response()->json(['ok' => true], 201);
            }

            return redirect('/siparis/'.$token)->with('ok', 'Dekont yüklendi. Banka doğrulaması bekleniyor.');

        }
        if ($r->has('invoice')) {
            abort_unless($o->invoice_file, 404);

            return \Storage::disk('local')->download($o->invoice_file, "HE-$o->id.pdf", ['Cache-Control' => 'private, no-store']);
        }
        if ($r->has('download')) {
            abort_unless($o->receipt, 404);

            return \Storage::disk('local')->download($o->receipt, null, ['Cache-Control' => 'private, no-store']);
        }
        $events = DB::table('order_events')->where('order_id', $o->id)->orderBy('id')->get();
        $bank = DB::table('banks')->where('approved', true)->find($o->bank_id);

        return response()->view('track', compact('o', 'bank', 'events'))->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex']);
    }

    public function review(Request $r, int $id)
    {
        abort_unless($r->user()->can('payment'), 403);
        $o = DB::table('orders')->find($id);
        abort_unless($o && $o->receipt, 404);
        if ($r->isMethod('get')) {
            if ($r->has('history')) {
                $history = DB::table('rejected_receipts')->where('order_id', $o->id)->latest('id')->paginate(20)->withQueryString();

                return view('receipts', compact('o', 'history'));
            }
            $path = $r->has('previous') ? DB::table('rejected_receipts')->where('order_id', $o->id)->where('id', $r->integer('previous'))->firstOrFail()->path : $o->receipt;
            $disk = \Storage::disk('local');
            if ($r->boolean('preview')) {
                $mime = $disk->mimeType($path);
                abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 415);

                return $disk->response($path, null, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "sandbox; default-src 'none'"]);
            }

            return $disk->download($path);
        }
        $r->validate(['decision' => 'required|in:approve,reject,review', 'reason' => 'nullable|required_if:decision,reject|string|max:500', 'note' => 'nullable|string|max:500', 'version' => 'required|string|size:64']);
        DB::transaction(function () use ($r, $id) {
            $current = DB::table('orders')->lockForUpdate()->find($id);
            abort_unless(hash_equals(hash('sha256', $current->receipt), $r->version) && in_array($current->status, ['Dekont Yüklendi', 'Ödeme İnceleniyor'], true), 409);
            $status = match ($r->decision) {
                'approve' => 'Ödeme Onaylandı','review' => 'Ödeme İnceleniyor','reject' => 'Ödeme Reddedildi'
            };
            abort_if($status === $current->status, 409);
            DB::table('orders')->where('id', $id)->update(['status' => $status, 'reason' => $r->decision === 'reject' ? $r->reason : null, 'updated_at' => now()]);
            Fulfillment::record($id, $current->status, $status, $r->user()->id, trim($r->reason.' '.$r->note));
            Finance::audit($r->user()->id, "Sipariş #$id · $status");
        });

        return back();
    }

    public function invoice(Request $r, int $id)
    {
        abort_unless($r->user()->can('payment'), 403);
        $r->validate(['invoice_file' => 'required|file|mimes:pdf|max:8192']);
        $o = DB::table('orders')->where('status', 'Ödeme Onaylandı')->where('id', $id)->firstOrFail();
        $path = $r->file('invoice_file')->store('invoices', 'local');
        abort_unless($path, 500);
        if (! DB::table('orders')->where('id', $id)->whereNull('invoice_file')->update(['invoice_file' => $path])) {
            \Storage::disk('local')->delete($path);
            abort(409);
        }
        Finance::audit($r->user()->id, "Sipariş #$id · Fatura yüklendi");

        return back()->with('ok', 'Fatura kaydedildi.');
    }

    public function draft(Request $r)
    {
        abort_unless($r->user()->can('shipping'), 403);
        if ($r->isMethod('get')) {
            return view('drafts', ['drafts' => DB::table('drafts')->latest('id')->paginate(20)]);
        }
        $v = $r->validate(['email' => 'required|email|max:150', 'items' => 'required|string|max:4000']);
        $lines = [];
        foreach (preg_split('/\R/', $v['items']) as $line) {
            if (! trim($line)) {
                continue;
            }
            if (! preg_match('/^([a-zA-Z0-9_-]{1,60})\s*=\s*([1-9][0-9]{0,4})$/D', trim($line), $m) || isset($lines[$m[1]])) {
                throw ValidationException::withMessages(['items' => 'Her satırda bir kez SKU=adet girin.']);
            }
            $lines[$m[1]] = (int) $m[2];
        }
        $products = DB::table('products')->where('active', true)->where('purchasable', true)->whereIn('sku', array_keys($lines))->get();
        if (! $lines || count($lines) !== $products->count()) {
            throw ValidationException::withMessages(['items' => 'Ürün bulunamadı veya satışa açık değil.']);
        }
        $items = [];
        foreach ($products as $p) {
            $qty = $lines[$p->sku] ?? 0;
            if ($qty < $p->minimum || $qty > min($p->maximum, $p->stock)) {
                throw ValidationException::withMessages(['items' => "$p->sku için adet geçersiz veya stok yetersiz."]);
            }
            $items[$p->id] = $qty;
        }
        $token = bin2hex(random_bytes(32));
        $id = DB::table('drafts')->insertGetId(['actor' => $r->user()->id, 'email' => $v['email'], 'token' => hash('sha256', $token), 'items' => json_encode($items), 'created_at' => now()]);
        Finance::audit($r->user()->id, "Manuel sipariş taslağı #$id");

        return back()->with('draftUrl', url('/taslak/'.$token));
    }

    public function receive(Request $r, string $token)
    {
        $draft = DB::table('drafts')->where('token', hash('sha256', $token))->whereNull('order_id')->where('created_at', '>=', now()->subDay())->firstOrFail();
        if ($r->isMethod('get')) {
            return response()->view('receive', ['number' => $draft->id])->header('Cache-Control', 'private, no-store');
        }
        $r->validate(['email' => 'required|email']);
        if (strcasecmp($r->email, $draft->email) !== 0 || session('cart')) {
            return back()->withErrors(['cart' => 'E-postanızı kontrol edin ve sepetinizi boşaltın.']);
        }
        session()->forget(['review', 'checkout_id', 'offer', 'coupon', 'shipping']);
        session(['draft' => $draft->id, 'cart' => json_decode($draft->items, true)]);

        return redirect('/sepet');
    }
}
