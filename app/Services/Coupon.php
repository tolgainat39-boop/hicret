<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Coupon
{
    public static function discount(object $coupon, array $items, int $fee): ?int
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
            if ($coupon->per_user && $past->where('coupon', $coupon->code)->count() >= $coupon->per_user) {
                return null;
            }
        }
        $eligible = 0;
        foreach ($items as $item) {
            if ($coupon->sku && $coupon->sku !== $item['sku']) {
                continue;
            }
            if ($coupon->brand && $coupon->brand !== $item['brand']) {
                continue;
            }
            if ($coupon->category_id && $coupon->category_id !== $item['category_id']) {
                continue;
            }
            $eligible += $item['qty'] * $item['price'];
        }
        if (! $eligible) {
            return null;
        }
        $value = match ($coupon->type) {
            'Yüzde' => (int) bcdiv(bcmul((string) $eligible, (string) $coupon->amount), '100', 0),
            'Kargo' => $fee,
            default => min($eligible, $coupon->amount)
        };

        return min($value, $coupon->cap ?? PHP_INT_MAX);
    }
}
