<?php

namespace App\Jobs;

use App\Services\Communications;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OrderNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 90;

    public function __construct(public int $event) {}

    public function handle(): void
    {
        Communications::configure();
        $e = DB::table('order_events')->find($this->event);
        $o = DB::table('orders')->find($e->order_id);
        $s = DB::table('settings')->find(1);
        if (! config('mail.default') || config('mail.default') === 'log') {
            return;
        }
        $template = DB::table('templates')->where('state', $e->state)->first();
        $map = ['{firma}' => $s->title, '{siparis}' => "HE-$o->id", '{durum}' => $e->state, '{isim}' => $o->customer];
        $subject = strtr($template?->subject ?? '{siparis} · {durum}', $map);
        $body = strtr($template?->body ?? '{durum}', $map);
        $url = $o->access ? url('/siparis/'.decrypt($o->access)) : null;
        Mail::send('notice', compact('body', 'o', 's', 'e', 'url'), fn ($m) => $m->to($o->email)->subject($subject));
        if ($s->email && in_array($e->state, ['Ödeme Bekleniyor', 'Dekont Yüklendi', 'İade Talebi Oluşturuldu'])) {
            Mail::raw(url('/panel'), fn ($m) => $m->to($s->email)->subject($subject));
        }
    }
}
