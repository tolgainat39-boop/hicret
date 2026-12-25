<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Coupon
{
    public static function discount(object $coupon, array $items, int $fee, array &$used = []): ?int
    {
        if ($coupon->per_user || $coupon->customer_email || $coupon->first_order) {
            $user = auth()->user();
            if (! $user?->hasVerifiedEmail() || ($coupon->customer_email && strcasecmp($coupon->customer_email, $user->email) !== 0)) {
                return null;
            }
            $past = DB::table('orders')->where('user_id', $user->id)->whereNotIn('delivery', Fulfillment::STOP);
            if ($coupon->first_order && $past->exists()) {
                return null;
            }
            if ($coupon->per_user && $past->where(fn ($q) => $q->where('coupon', $coupon->code)->orWhereIn('id', DB::table('order_coupons')->select('order_id')->where('code', $coupon->code)))->count() >= $coupon->per_user) {
                return null;
            }
        }
        $eligible = 0;
        $bundle = empty($coupon->bundle) ? [] : json_decode($coupon->bundle, true);
        if (array_diff($bundle, array_column($items, 'sku'))) {
            return null;
        }
        $amounts = [];
        foreach ($items as $idx => $item) {
            if ($bundle && ! in_array($item['sku'], $bundle, true)) {
                continue;
            }
            if ($coupon->sku && $coupon->sku !== $item['sku']) {
                continue;
            }
            if ($coupon->brand && $coupon->brand !== $item['brand']) {
                continue;
            }
            if ($coupon->category_id && $coupon->category_id !== $item['category_id']) {
                continue;
            }
            $amounts[$idx] = $item['qty'] * $item['price'] - ($used[$idx] ?? 0);
            $eligible += $amounts[$idx];
        }
        if (! $eligible) {
            return null;
        }
        $value = match ($coupon->type) {
            'Yüzde' => (int) bcdiv(bcmul((string) $eligible, (string) $coupon->amount), '100', 0),
            'Kargo' => $fee,
            default => min($eligible, $coupon->amount)
        };

        $result = min($value, $coupon->cap ?? PHP_INT_MAX);
        if ($coupon->type !== 'Kargo') {
            $remaining = $result;
            foreach ($amounts as $idx => $amount) {
                if (! $remaining) {
                    break;
                }
                $part = (int) bcdiv(bcmul((string) $remaining, (string) $amount, 0), (string) $eligible, 0);
                $used[$idx] = ($used[$idx] ?? 0) + $part;
                $eligible -= $amount;
                $remaining -= $part;
            }
        }

        return $result;
    }
}
