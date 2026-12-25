<?php

namespace App\Services;

use App\Jobs\OrderNotice;
use Illuminate\Support\Facades\DB;

class Fulfillment
{
    const STOP = ['İptal Edildi', 'İade Edildi'];

    public static function next(object $o): array
    {
        if ($o->status !== 'Ödeme Onaylandı') {
            return $o->delivery === 'Beklemede' && in_array($o->status, ['Ödeme Bekleniyor', 'Ödeme Reddedildi']) ? ['İptal Edildi'] : [];
        }

        return match ($o->delivery) {
            'Beklemede' => ['Sipariş Hazırlanıyor'],
            'Sipariş Hazırlanıyor' => ['Kargoya Verildi', 'Teslim Edildi'],
            'Kargoya Verildi' => ['Teslim Edildi'],
            'Teslim Edildi' => ['İade Talebi Oluşturuldu'],
            'İade Talebi Oluşturuldu' => ['İade Edildi', 'Teslim Edildi'],
            default => []
        };
    }

    public static function record(int $order, ?string $previous, string $state, ?int $actor = null, ?string $note = null): void
    {
        $event = DB::table('order_events')->insertGetId(compact('previous', 'state', 'actor', 'note') + ['order_id' => $order, 'created_at' => now()]);
        Communications::alert("Sipariş #$order · $state");
        OrderNotice::dispatch($event)->afterCommit();
    }

    public static function move(int $order, array $items, int $sign, string $reason): void
    {
        $levels = DB::table('products')->whereIn('id', array_column($items, 'id'))->get(['id', 'threshold', 'stock'])->keyBy('id');
        foreach ($items as $item) {
            $quantity = $sign * $item['qty'];
            $q = DB::table('products')->where('id', $item['id']);
            if ($quantity < 0) {
                $q->where('stock', '>=', -$quantity);
            }
            abort_unless($q->increment('stock', $quantity), 409);
            $level = $levels[$item['id']];
            if ($quantity < 0 && $level->stock + $quantity <= $level->threshold) {
                Communications::alert(($level->stock + $quantity === 0 ? 'Stok tükendi' : 'Kritik stok').' · '.$item['sku'], '/panel/katalog/'.$item['id']);
            }
            DB::table('stock_movements')->insert(compact('quantity', 'reason') + ['order_id' => $order, 'product_id' => $item['id'], 'created_at' => now()]);
        }
    }

    public static function advance(int $id, array $fields, ?int $actor): void
    {
        DB::transaction(function () use ($id, $fields, $actor) {
            $o = DB::table('orders')->lockForUpdate()->find($id);
            $state = $fields['delivery'];
            abort_unless($o && in_array($state, self::next($o), true), 409);
            if (in_array($state, self::STOP)) {
                self::move($id, json_decode($o->items, true), 1, $state);
                if (strlen((string) $o->coupon)) {
                    DB::table('coupons')->whereIn('code', explode(',', $o->coupon))->increment('remaining');
                }
            }
            $data = ['delivery' => $state, 'updated_at' => now()];
            if ($state === 'Kargoya Verildi') {
                $data += ['carrier' => $fields['carrier'], 'tracking' => $fields['tracking']];
            }
            DB::table('orders')->where('id', $id)->update($data);
            self::record($id, $o->delivery, $state, $actor, $fields['note'] ?? null);
            if ($actor) {
                Finance::audit($actor, "Sipariş #$id · $state");
            }
        }, 3);
    }
}
