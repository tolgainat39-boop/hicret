<?php

namespace App\Jobs;

use App\Services\Communications;
use App\Services\Fulfillment;
use App\Services\Letters;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class Outreach implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $userId, public string $kind, public int $id) {}

    public const SEGMENTS = ['Tümü', 'İlk alışveriş', 'Ödeme bekleyen', 'Önceki müşteriler', 'Terk edilmiş sepet'];

    public static function audience(string $segment)
    {
        $users = DB::table('users')->whereNotNull('marketing_consent')->whereNotNull('email_verified_at');
        $orders = DB::table('orders')->whereNotNull('user_id')->select('user_id')->whereNotIn('delivery', Fulfillment::STOP);

        return match ($segment) {
            'Tümü' => $users,
            'İlk alışveriş' => $users->whereNotIn('id', $orders),
            'Ödeme bekleyen' => $users->whereIn('id', $orders->where('status', 'Ödeme Bekleniyor')),
            'Önceki müşteriler' => $users->whereIn('id', $orders->where('status', 'Ödeme Onaylandı')),
            'Terk edilmiş sepet' => $users->whereIn('id', DB::table('baskets')->select('user_id')->where('updated_at', '<', now()->subHour())->whereNull('reminded')),
        };
    }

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
            [$subject,$body] = Letters::render('Ödeme hatırlatması', ['{siparis}' => "HE-$order->id"]);
            $url = url('/siparis/'.decrypt($order->access));
        } else {
            $campaign = DB::table('campaigns')->whereNotNull('sent_at')->find($this->id);
            if (! $campaign || $user->marketing_consent > $campaign->sent_at) {
                return;
            }
            if (! self::audience($campaign->segment)->where('id', $user->id)->exists()) {
                return;
            }
            [$subject,$body] = Letters::render($campaign->kind, ['{konu}' => $campaign->subject, '{mesaj}' => $campaign->message]);
            $url = url('/katalog');
        }
        $key = "$this->kind-$this->id-$user->id";
        if (! DB::table('mail_records')->insertOrIgnore(['reference' => $key, 'status' => 'Gönderiliyor', 'created_at' => now()])) {
            return;
        }
        try {
            Letters::deliver($user->email, $subject, $body, $url, true);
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
