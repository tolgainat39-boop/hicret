<?php

namespace App\Jobs;

use App\Services\Communications;
use App\Services\Letters;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class StockNotice implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $id) {}

    public function handle(): void
    {
        Communications::configure();
        if (! in_array(config('mail.default'), ['smtp', 'array'])) {
            return;
        }
        $watch = DB::table('stock_alerts')->whereNull('sent_at')->find($this->id);
        if (! $watch) {
            return;
        }
        $p = DB::table('products')->where('active', true)->where('purchasable', true)->whereColumn('stock', '>=', 'minimum')->find($watch->product_id);
        $u = DB::table('users')->whereNotNull('email_verified_at')->find($watch->user_id);
        if (! $p || ! $u) {
            return;
        }
        if (! DB::table('stock_alerts')->where('id', $watch->id)->whereNull('sent_at')->update(['sent_at' => now()])) {
            return;
        }
        Letters::send($u->email, 'Stok bildirimi', url('/urun/'.$p->slug), ['{urun}' => $p->name]);
    }
}
