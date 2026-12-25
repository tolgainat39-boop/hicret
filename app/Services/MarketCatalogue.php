<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MarketCatalogue
{
    private const PATH = 'catalog/2026-12-25/';

    public static function import(): array
    {
        $source = resource_path(self::PATH);
        $rows = json_decode(file_get_contents($source.'products.json'), true, 512, JSON_THROW_ON_ERROR);

        return DB::transaction(function () use ($rows, $source) {
            DB::table('settings')->lockForUpdate()->find(1);
            $categories = DB::table('categories')->pluck('id', 'slug');
            $normalize = fn (string $s) => preg_replace('/[^a-z0-9]/', '', Catalog::normalize($s));
            $existing = DB::table('products')->select('brand', 'model', 'name', 'sku', 'slug')->get();
            $report = [];
            foreach ($rows as $row) {
                $sku = $row['sku'];
                $slug = Str::slug($row['name']);
                $brand = $row['brand'];
                $model = $row['model'];
                if ($existing->contains(fn ($p) => $p->sku === $sku || $p->slug === $slug || $normalize($p->name) === $normalize($row['name']) || ($normalize($p->brand) === $normalize($brand) && ($normalize((string) $p->model) === $normalize($model) || str_contains($normalize($p->name), $normalize($model)))))) {
                    $report[$sku] = 'Mevcut kayıt korundu';

                    continue;
                }
                $category = $categories[$row['category']] ?? null;
                if (! $category) {
                    $report[$sku] = 'Kategori bulunamadı · '.$row['category'];

                    continue;
                }
                $values = array_column($row['offers'], 'kurus');
                sort($values, SORT_NUMERIC);
                if (count($values) !== 3 || $values[0] <= 0 || count(array_unique(array_map($normalize, array_column($row['offers'], 'seller')))) !== 3) {
                    throw new RuntimeException("Geçersiz fiyat örneklemi · $sku");
                }
                $price = intdiv($values[1] * 65 + 50, 100);
                $known = DB::table('brands')->where('name', $brand)->first();
                if (! $known) {
                    $brandSlug = Str::slug($brand);
                    if (DB::table('brands')->where('slug', $brandSlug)->exists()) {
                        $report[$sku] = 'Marka adresi başka kayıtta kullanılıyor';

                        continue;
                    }
                    DB::table('brands')->insert(['slug' => $brandSlug, 'name' => $brand]);
                } else {
                    $brand = $known->name;
                }
                $bytes = file_get_contents($source.$sku.'.webp');
                $photo = 'products/market/'.$sku.'-'.substr(hash('sha256', $bytes), 0, 16).'.webp';
                if (! Storage::disk('public')->exists($photo) && ! Storage::disk('public')->put($photo, $bytes)) {
                    throw new RuntimeException("Görsel kaydedilemedi · $sku");
                }
                $id = DB::table('products')->insertGetId(compact('sku', 'slug', 'brand', 'model', 'photo', 'price') + [
                    'category_id' => $category, 'stock' => 0, 'active' => true, 'purchasable' => false, 'quotable' => true, 'featured' => true, 'vat' => 20,
                    'name' => $row['name'], 'description' => $row['description'], 'alt' => $row['name'].' temsili teknik çizimi',
                    'search' => Catalog::normalize(implode(' ', [$sku, $model, $row['name'], ...array_keys($row['specs']), ...array_values($row['specs'])])),
                ]);
                foreach ($row['specs'] as $name => $value) {
                    DB::table('specs')->insert(compact('name', 'value') + ['product_id' => $id]);
                }
                DB::table('prices')->insert(['product_id' => $id, 'price' => $price, 'created_at' => now()]);
                Finance::audit(0, "SSH katalog · $sku · #$id");
                $report[$sku] = 'Teklife açıldı · '.number_format($price / 100, 2, ',', '.').' ₺';
            }

            return $report;
        });
    }
}
