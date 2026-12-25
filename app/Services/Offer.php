<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Offer
{
    public static function build(object $inquiry, int $unit, array $extra): array
    {
        $source = collect($extra);
        $products = DB::table('products')->where('active', true)
            ->where(fn ($q) => $q->where('id', $inquiry->product_id)->orWhereIn('sku', $source->pluck('sku')))
            ->get(['id', 'name', 'sku', 'vat', 'variant']);
        $root = $products->firstWhere('id', $inquiry->product_id);
        if (! $root || $products->count() !== count($extra) + 1) {
            throw ValidationException::withMessages(['lines' => 'Geçersiz, yinelenen veya yayında olmayan ürün var.']);
        }
        $lines = [(array) $root + ['qty' => $inquiry->qty, 'unit' => $unit]];
        foreach ($extra as $input) {
            $product = $products->firstWhere('sku', '===', $input['sku']);
            if (! $product) {
                throw ValidationException::withMessages(['lines' => 'Ürün kodunun yazımını kontrol edin.']);
            }
            $lines[] = (array) $product + ['qty' => (int) $input['qty'], 'unit' => (int) bcmul($input['unit'], '100', 0)];
        }

        return $lines;
    }

    public static function lines(object $item): array
    {
        if ($item->lines) {
            return json_decode($item->lines, true, 512, JSON_THROW_ON_ERROR);
        }
        if (! $item->unit) {
            return [];
        }
        $p = DB::table('products')->where('id', $item->product_id)->firstOrFail(['id', 'name', 'sku', 'vat', 'variant']);

        return [(array) $p + ['qty' => $item->qty, 'unit' => $item->unit]];
    }

    public static function subtotal(array $lines): int
    {
        return array_sum(array_map(fn ($line) => $line['qty'] * $line['unit'], $lines));
    }
}
