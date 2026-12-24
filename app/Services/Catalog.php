<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Catalog
{
    public static function price(object $p): int
    {
        $date = today()->toDateString();

        return $p->sale && $p->sale < $p->price && $p->starts <= $date && $p->ends >= $date ? $p->sale : $p->price;
    }

    public static function priceSql(): string
    {
        $date = today()->toDateString();

        return "(CASE WHEN sale>0 AND sale<price AND '$date' BETWEEN starts AND ends THEN sale ELSE price END)";
    }

    public static function normalize(string $s): string
    {
        return strtolower(Str::ascii($s, 'tr'));
    }

    public static function search($query, string $text)
    {
        $term = '%'.str_replace(['%', '_'], ['', ''], self::normalize($text)).'%';
        $cats = DB::table('categories')->get(['id', 'name'])->filter(fn ($c) => str_contains(self::normalize($c->name), trim($term, '%')))->pluck('id');

        return $query->where(fn ($q) => $q->where('search', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('name', 'like', $term)->orWhere('brand', 'like', $term)->orWhereIn('category_id', $cats));
    }

    public static function stock(int $id, int $qty, string $reason): void
    {
        if ($qty) {
            DB::table('stock_movements')->insert(['product_id' => $id, 'quantity' => $qty, 'reason' => $reason, 'created_at' => now()]);
        }
    }
}
