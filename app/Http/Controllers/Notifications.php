<?php

namespace App\Http\Controllers;

use App\Jobs\Outreach;
use App\Services\Communications;
use App\Services\Finance;
use App\Services\Letters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Notifications
{
    private function check(Request $r): void
    {
        abort_unless($r->user()->role === 'Süper Yönetici', 403);
    }

    public function index(Request $r)
    {
        $this->check($r);
        $settings = DB::table('settings')->find(1);
        $smtp = $settings->smtp ? decrypt($settings->smtp) : Communications::mailProfile();
        unset($smtp['secret']);
        $alerts = DB::table('alerts')->latest('id')->paginate(30);
        $templates = DB::table('templates')->get();

        $recent = DB::table('audit')->where('event', 'like', 'Posta testi · %')->latest('id')->limit(25)->get();

        return view('notifications', compact('recent', 'alerts', 'templates', 'smtp', 'settings'));
    }

    public function testTemplate(Request $r)
    {
        $this->check($r);
        $data = $r->validate(['email' => 'required|string|email:rfc|max:150', 'template' => 'required|integer|exists:templates,id']);
        $template = DB::table('templates')->find($data['template']);
        $name = $template->state;
        $s = DB::table('settings')->find(1);
        $simulation = app()->environment('testing') && config('mail.default') === 'array';
        if (! $s->smtp && config('mail.default') !== 'smtp' && ! $simulation) {
            return response()->json(['message' => 'Önce SMTP ayarlarını kaydedin.'], 422);
        }
        $vars = ['{firma}' => $s->title, '{isim}' => 'Test kullanıcısı', '{siparis}' => 'HE-TEST', '{durum}' => $name, '{urun}' => 'Örnek ekipman', '{talep}' => 'TEST', '{konu}' => $name, '{mesaj}' => 'Bu bir test iletisidir. Gerçek bir kampanya veya kupon içermez.'];
        $outcome = 'Gönderilemedi';
        try {
            Communications::configure();
            [$subject,$body] = Letters::render($name, $vars);
            $subject = '[TEST] '.$subject;
            $body = "Test iletisi · $name\n\n".$body;
            $url = url('/');
            $company = $s;
            $preferences = in_array($name, ['Sepet hatırlatması', 'Ödeme hatırlatması', 'Kampanya', 'Kupon']);
            $view = in_array($name, ['Hoş geldiniz', 'E-posta doğrulama', 'Şifre sıfırlama', 'Talep yanıtı', 'Kurumsal teklif', 'Stok bildirimi']) || $preferences ? 'letter' : 'notice';
            $sent = Mail::send($view, compact('subject', 'body', 'url', 'company', 'preferences', 's'), fn ($mail) => $mail->to($data['email'])->subject($subject));
            if ($sent) {
                $outcome = $simulation ? 'Simülasyon başarılı' : 'SMTP kabul etti';
            }
        } catch (\Throwable) {
            // SMTP exceptions may contain credentials or message bodies.
        }
        Finance::audit($r->user()->id, "Posta testi · $name · $outcome");

        return response()->json(['ok' => $outcome !== 'Gönderilemedi', 'message' => $outcome]);
    }

    public function save(Request $r, string $op)
    {
        $this->check($r);
        if ($op === 'read') {
            DB::table('alerts')->whereNull('read_at')->when($r->filled('id'), fn ($q) => $q->where('id', $r->integer('id')))->update(['read_at' => now()]);

            return back();
        }
        switch ($op) {
            case 'smtp':
                $data = $r->validate(['host' => 'required|string|max:180|regex:/^[a-zA-Z0-9.-]+$/D', 'port' => 'required|integer|in:465,587', 'username' => 'required|string|max:150', 'secret' => 'nullable|string|max:500', 'sender' => 'required|email|max:150', 'label' => 'required|string|max:150']);
                $data['local'] = $r->boolean('local') && (int) $data['port'] === 465;
                $old = DB::table('settings')->value('smtp');
                $old = $old ? decrypt($old) : [];
                if (! $r->filled('secret')) {
                    if (! $old || $old['host'] !== $data['host'] || $old['username'] !== $data['username'] || (bool) ($old['local'] ?? false) !== $data['local'] || (int) $old['port'] !== (int) $data['port']) {
                        throw ValidationException::withMessages(['secret' => 'Yeni bağlantı için SMTP parolası gereklidir.']);
                    }
                    $data['secret'] = $old['secret'];
                }
                DB::table('settings')->update(['smtp' => encrypt($data)]);
                break;
            case 'test':
                return redirect('/panel/bildirim?bolum=test');
            case 'template':
                $data = $r->validate(['subject' => ['required', 'string', 'max:160', 'not_regex:/[\r\n]/'], 'body' => 'required|string|max:5000']);
                DB::table('templates')->where('id', $r->integer('id'))->update($data);
                break;
            case 'analytics': DB::table('settings')->update(['analytics' => $r->boolean('analytics')]);
                break;
            default:abort(404);
        }
        Finance::audit($r->user()->id, "Bildirim ayarı · $op");

        return back()->with('ok', 'İşlem tamamlandı.');
    }

    public function stats(Request $r)
    {
        $this->check($r);
        $visits = DB::table('visits')->where('seen', '>=', now()->subMinutes(5))->latest('seen')->limit(100)->get(['page', 'browser', 'device', 'source', 'seen']);
        if ($r->expectsJson()) {
            return response()->json($visits);
        }
        $summary = [];
        foreach (['Bugün' => today(), 'Bu hafta' => now()->startOfWeek(), 'Bu ay' => now()->startOfMonth(), 'Bu yıl' => now()->startOfYear()] as $title => $since) {
            $q = DB::table('orders')->where('created_at', '>=', $since);
            $summary[$title] = ['orders' => $q->count(), 'sales' => $q->where('status', 'Ödeme Onaylandı')->where('delivery', '!=', 'İade Edildi')->sum('total')];
        }
        $r->validate(['start' => 'nullable|date_format:Y-m-d', 'end' => 'nullable|date_format:Y-m-d']);
        $start = $r->filled('start') ? $r->date('start')->startOfDay() : today()->subDays(29);
        $end = $r->filled('end') ? $r->date('end')->endOfDay() : now()->endOfDay();
        if ($end < $start || $start->diffInDays($end) > 366) {
            return redirect('/panel/rapor')->withErrors(['range' => 'En fazla 366 günlük geçerli aralık seçin.']);
        }
        $range = [$start, $end];
        $orders = DB::table('orders')->whereBetween('created_at', $range);
        $paid = (clone $orders)->where('status', 'Ödeme Onaylandı')->where('delivery', '!=', 'İade Edildi');
        $visitors = DB::table('visits')->whereBetween('day', [$start->toDateString(), $end->toDateString()]);
        $graphs = [
            'Günlük satış (₺)' => (clone $paid)->selectRaw('DATE(created_at) as day, SUM(total)/100.0 as amount')->groupByRaw('DATE(created_at)')->orderBy('day')->pluck('amount', 'day'),
            'Günlük oturum' => (clone $visitors)->selectRaw('day, COUNT(*) as amount')->groupBy('day')->orderBy('day')->pluck('amount', 'day'),
            'Trafik kaynağı' => (clone $visitors)->selectRaw('source, COUNT(*) as amount')->groupBy('source')->orderByDesc('amount')->limit(10)->pluck('amount', 'source'),
            'Ödeme durumu' => (clone $orders)->selectRaw('status, COUNT(*) as amount')->groupBy('status')->pluck('amount', 'status'),
            'Teslimat durumu' => (clone $orders)->selectRaw('delivery, COUNT(*) as amount')->groupBy('delivery')->pluck('amount', 'delivery'),
        ];
        $lines = DB::table('stock_movements as m')->join('orders as o', 'o.id', '=', 'm.order_id')->join('products as p', 'p.id', '=', 'm.product_id')->join('categories as c', 'c.id', '=', 'p.category_id')->where('o.status', 'Ödeme Onaylandı')->where('o.delivery', '!=', 'İade Edildi')->where('m.quantity', '<', 0)->whereBetween('o.created_at', $range);
        foreach (['Marka satış adedi' => 'p.brand', 'Kategori satış adedi' => 'c.name', 'Ürün satış adedi' => 'p.sku'] as $label => $field) {
            $graphs[$label] = (clone $lines)->selectRaw("$field as label,SUM(-m.quantity) as amount")->groupBy($field)->orderByDesc('amount')->limit(10)->pluck('amount', 'label');
        }
        $daily = DB::table('visits')->where('day', today()->toDateString())->count();
        $baskets = DB::table('baskets')->leftJoin('users', 'users.id', '=', 'baskets.user_id')->select('baskets.*', 'users.name', 'users.email', 'users.marketing_consent', 'users.email_verified_at')->where('baskets.updated_at', '<', now()->subHour())->latest('baskets.updated_at')->paginate(30);
        $waiting = DB::table('orders')->where('status', 'Ödeme Bekleniyor')->where('delivery', 'Beklemede')->latest('id')->paginate(30, ['id', 'email', 'customer', 'total', 'created_at'], 'orders');

        return view('stats', compact('graphs', 'start', 'end', 'summary', 'daily', 'visits', 'baskets', 'waiting'));
    }

    public function remind(Request $r, string $reference)
    {
        $this->check($r);
        if (config('mail.default') !== 'smtp') {
            return back()->withErrors(['smtp' => 'Önce SMTP ayarlarını tamamlayın.']);
        }
        $cart = DB::table('baskets')->where('reference', $reference)->where('updated_at', '<', now()->subHour())->whereNull('reminded')->first();
        abort_unless($cart && $cart->user_id, 409);
        $buyer = DB::table('users')->whereNotNull('marketing_consent')->whereNotNull('email_verified_at')->find($cart->user_id);
        abort_unless($buyer, 403);
        abort_unless(DB::table('baskets')->where('reference', $reference)->whereNull('reminded')->where('updated_at', $cart->updated_at)->update(['reminded' => now()]), 409);
        Letters::send($buyer->email, 'Sepet hatırlatması', url('/sepet'), [], true);
        Finance::audit($r->user()->id, "Sepet hatırlatması #$buyer->id");

        return back()->with('ok', 'Hatırlatma gönderildi.');
    }

    public function marketing(Request $r)
    {
        $this->check($r);
        if ($r->isMethod('get')) {
            return view('marketing', [
                'campaigns' => DB::table('campaigns')->latest('id')->paginate(20),
                'count' => DB::table('users')->whereNotNull('email_verified_at')->whereNotNull('marketing_consent')->count(),
                'hours' => DB::table('settings')->value('reminder_hours'),
            ]);
        }
        $r->validate(['action' => 'required|in:draft,send,remind,schedule']);
        if ($r->action === 'draft') {
            $data = $r->validate(['subject' => ['required', 'string', 'max:140', 'not_regex:/[\r\n]/'], 'message' => 'required|string|max:5000']);
            $data += $r->validate(['kind' => 'sometimes|in:Kampanya,Kupon', 'segment' => ['sometimes', Rule::in(Outreach::SEGMENTS)]]);
            DB::table('campaigns')->insert($data + ['created_at' => now()]);

            return back()->with('ok', 'Taslak kaydedildi. Göndermeden önce metni kontrol edin.');
        }
        if ($r->action === 'schedule') {
            $r->validate(['hours' => 'nullable|integer|min:1|max:720']);
            DB::table('settings')->update(['reminder_hours' => $r->hours]);
        } else {
            if (config('mail.default') !== 'smtp' && ! DB::table('settings')->value('smtp')) {
                return back()->withErrors(['smtp' => 'SMTP yapılandırılmadı.']);
            }
            if ($r->action === 'send') {
                $id = $r->integer('id');
                abort_unless(DB::table('campaigns')->where('id', $id)->whereNull('sent_at')->update(['sent_at' => now()]), 409);
                Outreach::audience(DB::table('campaigns')->where('id', $id)->value('segment'))->select('id')->chunkById(100, function ($users) use ($id) {
                    foreach ($users as $u) {
                        Outreach::dispatch($u->id, 'campaign', $id);
                    }
                });
            } elseif ($r->filled('id')) {
                $order = DB::table('orders')->where('id', $r->integer('id'))->whereNotNull('user_id')->firstOrFail();
                Outreach::dispatch($order->user_id, 'order', $order->id);
            } else {
                Outreach::awaiting(1);
            }
        }
        Finance::audit($r->user()->id, 'Pazarlama · '.$r->action);

        return back()->with('ok', $r->action === 'schedule' ? 'Hatırlatma ayarları güncellendi.' : 'Gönderim kuyruğa alındı.');
    }
}
