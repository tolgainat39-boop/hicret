<?php

namespace App\Http\Controllers;

use App\Http\Requests\Checkout;
use App\Services\Communications;
use App\Services\Finance;
use App\Services\Letters;
use App\Services\Offer;
use App\Services\WebImage;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Relations
{
    const ROLES = ['Süper Yönetici', 'Yönetici', 'Müşteri Destek Yetkilisi'];

    public function start(Request $r)
    {
        $data = $r->validate(['kind' => 'required|in:Teklif,Destek', 'company' => 'nullable|required_if:kind,Teklif|string|max:160', 'name' => 'required|string|max:120', 'email' => 'required|email|max:150', 'phone' => 'nullable|required_if:kind,Teklif|string|max:25', 'product_id' => 'nullable|required_if:kind,Teklif|integer', 'city' => ['nullable', 'required_if:kind,Teklif', Rule::in(array_keys(Checkout::cities()))], 'qty' => 'nullable|required_if:kind,Teklif|integer|min:1|max:10000', 'message' => 'nullable|required_if:kind,Destek|string|max:3000']);
        if ($data['kind'] === 'Teklif') {
            DB::table('products')->where('active', true)->where('quotable', true)->where('id', $data['product_id'])->firstOrFail();
        } else {
            unset($data['product_id']);
        }
        if ($r->user()) {
            $data['email'] = $r->user()->email;
        }
        $token = bin2hex(random_bytes(32));
        DB::table('inquiries')->insert($data + ['user_id' => $r->user()?->id, 'token' => hash('sha256', $token), 'access' => encrypt($token), 'created_at' => now(), 'updated_at' => now()]);
        Communications::alert('Yeni talep · '.$data['kind'], '/panel/talepler');

        return redirect('/talep/'.$token);
    }

    public function view(Request $r, string $token)
    {
        $item = DB::table('inquiries')->where('token', hash('sha256', $token))->firstOrFail();
        $lines = Offer::lines($item);
        $store = DB::table('settings')->find(1);
        if ($r->isMethod('post')) {
            abort_unless($item->state === 'Teklif Hazır' && $item->expires >= today()->toDateString(), 409);
            if ($r->input('decision') === 'reject') {
                abort_unless(DB::table('inquiries')->where('id', $item->id)->where('state', 'Teklif Hazır')->update(['state' => 'Reddedildi', 'updated_at' => now()]), 409);

                return back();
            }
            abort_unless($r->input('decision') === 'accept', 422);
            if (session('cart') && session('offer') !== $item->id) {
                return back()->withErrors(['cart' => 'Teklifi kullanmak için önce mevcut sepeti boşaltın.']);
            }
            session()->forget(['coupon', 'shipping', 'review', 'checkout_id']);
            session(['offer' => $item->id, 'cart' => array_column($lines, 'qty', 'id')]);

            return redirect('/sepet');
        }
        $values = compact('item', 'lines', 'store');
        if ($r->has('pdf')) {
            abort_unless($item->unit, 404);
            $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans', 'isJavascriptEnabled' => false]);
            $pdf->loadHtml(view('offer', $values)->render(), 'UTF-8');
            $pdf->render();

            return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="teklif-'.$item->id.'.pdf"', 'Cache-Control' => 'private, no-store']);
        }

        return response()->view('inquiry', $values)->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function inbox(Request $r)
    {
        abort_unless($r->user()->can('tickets'), 403);
        $requests = DB::table('inquiries')->leftJoin('products', 'products.id', '=', 'inquiries.product_id')->select('inquiries.*', 'products.name as product')->latest('inquiries.id')->paginate(25);
        $reviews = DB::table('reviews')->join('products', 'products.id', '=', 'reviews.product_id')->select('reviews.*', 'products.name as product')->latest('reviews.id')->paginate(25, ['*'], 'reviews');

        return view('inbox', compact('requests', 'reviews'));
    }

    public function answer(Request $r, int $id)
    {
        abort_unless($r->user()->can('tickets'), 403);
        $item = DB::table('inquiries')->find($id);
        abort_unless($item && $item->state === 'Yeni', 409);
        $data = $r->validate(['answer' => 'required|string|max:3000']);
        $data['state'] = 'Yanıtlandı';
        if ($item->kind === 'Teklif') {
            abort_unless($r->user()->can('quotes'), 403);
            $data += $r->validate(['unit' => 'required|numeric|decimal:0,2|min:0.01|max:99999999', 'discount' => 'required|numeric|decimal:0,2|min:0|max:99999999', 'fee' => 'required|numeric|decimal:0,2|min:0|max:99999999', 'expires' => 'required|date_format:Y-m-d|after_or_equal:today']);
            foreach (['unit', 'discount', 'fee'] as $key) {
                $data[$key] = (int) bcmul($data[$key], '100', 0);
            }
            $r->validate(['lines' => 'nullable|array|max:49', 'lines.*.sku' => 'required|alpha_dash:ascii|distinct|max:60', 'lines.*.unit' => 'required|numeric|decimal:0,2|min:0.01|max:99999999', 'lines.*.qty' => 'required|integer|min:1|max:10000']);
            $lines = Offer::build($item, $data['unit'], $r->input('lines') ?? []);
            $data['lines'] = json_encode($lines, JSON_THROW_ON_ERROR);
            if ($data['discount'] >= Offer::subtotal($lines)) {
                throw ValidationException::withMessages(['discount' => 'İndirim toplamdan düşük olmalıdır.']);
            }
            $data['state'] = 'Teklif Hazır';
        }
        DB::transaction(function () use ($id, $data, $r) {
            abort_unless(DB::table('inquiries')->where('id', $id)->where('state', 'Yeni')->update($data + ['updated_at' => now()]), 409);
            Finance::audit($r->user()->id, "Talep #$id yanıtlandı");
        });

        return back()->with('ok', 'Yanıt kaydedildi.');
    }

    public function send(Request $r, int $id)
    {
        abort_unless($r->user()->can('tickets'), 403);
        $item = DB::table('inquiries')->whereNotNull('answer')->where('id', $id)->firstOrFail();
        if (config('mail.default') !== 'smtp') {
            return back()->withErrors(['smtp' => 'Önce SMTP yapılandırın.']);
        }
        Letters::send($item->email, $item->state === 'Teklif Hazır' ? 'Kurumsal teklif' : 'Talep yanıtı', url('/talep/'.decrypt($item->access)), ['{talep}' => '#'.$id]);
        Finance::audit($r->user()->id, "Talep #$id e-posta gönderimi");

        return back()->with('ok', 'E-posta gönderildi.');
    }

    public function photo(Request $r, int $id)
    {
        $review = DB::table('reviews')->whereNotNull('photo')->find($id);
        abort_unless($review && ($r->user()?->can('tickets') || ($review->state === 'Yayında' && DB::table('products')->where('active', true)->where('id', $review->product_id)->exists())), 404);

        return \Storage::disk('local')->response($review->photo, 'yorum.webp', ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }

    public function review(Request $r, int $id)
    {
        $data = $r->validate(['rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|max:2000']);
        DB::table('products')->where('active', true)->where('id', $id)->firstOrFail();
        $uid = $r->user()->id;
        $verified = DB::table('orders')->where('user_id', $uid)->where('status', 'Ödeme Onaylandı')->where('delivery', 'Teslim Edildi')->pluck('items')->contains(fn ($items) => in_array($id, array_column(json_decode($items, true), 'id'), true));
        $r->validate(['photo' => 'nullable|file|image|mimes:jpeg,jpg,png,webp|max:4096']);
        $data['photo'] = $r->hasFile('photo') ? WebImage::store($r->file('photo'), 'reviews', 'local') : null;
        $data['revision'] = bin2hex(random_bytes(16));
        try {
            $previous = DB::transaction(function () use ($data, $id, $uid, $verified) {
                DB::table('users')->where('id', $uid)->lockForUpdate()->firstOrFail();
                $key = ['user_id' => $uid, 'product_id' => $id];
                $old = DB::table('reviews')->where($key)->lockForUpdate()->first();
                DB::table('reviews')->updateOrInsert($key, $data + ['verified' => $verified, 'state' => 'Yeni', 'answer' => null, 'created_at' => now(), 'updated_at' => now()]);

                return $old?->photo;
            });
        } catch (\Throwable $e) {
            if ($data['photo']) {
                \Storage::disk('local')->delete($data['photo']);
            }
            throw $e;
        }
        if ($previous) {
            \Storage::disk('local')->delete($previous);
        }
        Communications::alert("Yeni ürün yorumu #$id", '/panel/talepler');

        return back()->with('ok', 'Yorumunuz incelemeye alındı.');
    }

    public function moderate(Request $r, int $id)
    {
        abort_unless($r->user()->can('tickets'), 403);
        $data = $r->validate(['state' => 'required|in:Yayında,Reddedildi,Gizli,Spam', 'answer' => 'nullable|string|max:2000']);
        $r->validate(['revision' => 'nullable|string|size:32']);
        abort_unless(DB::table('reviews')->where('id', $id)->where('revision', $r->input('revision'))->update($data + ['revision' => bin2hex(random_bytes(16)), 'updated_at' => now()]), 409);
        Finance::audit($r->user()->id, "Yorum #$id · ".$data['state']);

        return back();
    }
}
