<?php

namespace App\Jobs;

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
        $e = DB::table('order_events')->find($this->event);
        $o = DB::table('orders')->find($e->order_id);
        $s = DB::table('settings')->find(1);
        if (! config('mail.default') || config('mail.default') === 'log') {
            return;
        }
        $subject = "$s->title · HE-$o->id · $e->state";
        $url = $o->access ? url('/siparis/'.decrypt($o->access)) : null;
        Mail::send('notice', compact('o', 's', 'e', 'url'), fn ($m) => $m->to($o->email)->subject($subject));
        if ($s->email && in_array($e->state, ['Ödeme Bekleniyor', 'Dekont Yüklendi', 'İade Talebi Oluşturuldu'])) {
            Mail::raw(url('/panel'), fn ($m) => $m->to($s->email)->subject($subject));
        }
    }
}
