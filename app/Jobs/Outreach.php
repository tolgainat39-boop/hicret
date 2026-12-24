<?php

namespace App\Jobs;

use App\Services\Communications;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class Outreach implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $userId, public string $kind, public int $id) {}

    public function handle(): void
    {
        Communications::configure();
        $user = DB::table('users')->whereNotNull('email_verified_at')->whereNotNull('marketing_consent')->find($this->userId);
        if (! $user) {
            return;
        }
        if (! in_array(config('mail.default'), ['smtp', 'array'])) {
            throw new \RuntimeException('SMTP yapılandırması gerekli.');
        }
        if ($this->kind === 'order') {
            $order = DB::table('orders')->where('user_id', $user->id)->where('email', $user->email)->where('status', 'Ödeme Bekleniyor')->where('delivery', 'Beklemede')->whereNull('reminded')->find($this->id);
            if (! $order?->access) {
                return;
            }
            $subject = "HE-$order->id · Ödeme hatırlatması";
            $body = 'Ödeme bekleyen siparişinizi görüntüleyin. '.url('/siparis/'.decrypt($order->access));
        } else {
            $campaign = DB::table('campaigns')->whereNotNull('sent_at')->find($this->id);
            if (! $campaign || $user->marketing_consent > $campaign->sent_at) {
                return;
            }
            $subject = $campaign->subject;
            $body = $campaign->message;
        }
        $key = "$this->kind-$this->id-$user->id";
        if (! DB::table('mail_records')->insertOrIgnore(['reference' => $key, 'status' => 'Gönderiliyor', 'created_at' => now()])) {
            return;
        }
        try {
            Mail::raw($body."\n\nİletişim tercihlerinizi değiştirin. ".url('/hesabim'), fn ($m) => $m->to($user->email)->subject($subject));
            DB::table('mail_records')->where('reference', $key)->update(['status' => 'Gönderildi']);
            if ($this->kind === 'order') {
                DB::table('orders')->where('id', $this->id)->update(['reminded' => now()]);
            }
        } catch (\Throwable $e) {
            DB::table('mail_records')->where('reference', $key)->update(['status' => 'Hata']);
            Communications::alert('E-posta teslimi doğrulanamadı · '.$key, '/panel/bildirim');
            throw $e;
        }
    }

    public static function awaiting(int $hours): void
    {
        DB::table('orders')->join('users', 'orders.user_id', '=', 'users.id')->whereNotNull('users.marketing_consent')->whereNotNull('users.email_verified_at')->where('orders.status', 'Ödeme Bekleniyor')->where('orders.delivery', 'Beklemede')->where('orders.created_at', '<=', now()->subHours($hours))->whereNull('orders.reminded')->select('orders.id', 'orders.user_id')->chunkById(100, function ($orders) {
            foreach ($orders as $order) {
                self::dispatch($order->user_id, 'order', $order->id);
            }
        }, 'orders.id', 'id');
    }
}
