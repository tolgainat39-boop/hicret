<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Navigation
{
    public const TARGETS = ['/sepet' => 'Sepet', '/hesabim' => 'Hesabım', '/' => 'Ana sayfa', '/katalog' => 'Tüm ürünler', '/katalog?sale=1' => 'Kampanyalar', '/iletisim' => 'İletişim', '/takip' => 'Sipariş takibi', '/rehber' => 'Satın alma rehberleri', '/liste/favorites' => 'Favoriler', '/liste/compare' => 'Karşılaştır'];

    public static function targets(?array $paths = null): array
    {
        $targets = self::TARGETS;
        foreach (['kategori' => 'categories', 'marka' => 'brands', 'bilgi' => 'pages'] as $prefix => $table) {
            $start = '/'.$prefix.'/';
            $query = DB::table($table);
            if ($paths !== null) {
                $slugs = [];
                foreach ($paths as $path) {
                    if (str_starts_with($path, $start)) {
                        $slugs[] = substr($path, strlen($start));
                    }
                }
                if (! $slugs) {
                    continue;
                }
                $query->whereIn('slug', $slugs);
            }
            if ($table === 'pages') {
                $query->where('published', true);
            }
            foreach ($query->pluck($table === 'pages' ? 'title' : 'name', 'slug') as $slug => $title) {
                $targets[$start.$slug] = $title;
            }
        }

        return $targets;
    }

    public static function parse(?string $value, bool $strict = true): array
    {
        $items = [];
        $paths = [];
        foreach (explode("\n", (string) $value) as $row) {
            $paths[] = trim(explode('|', $row, 3)[2] ?? '');
        }
        $targets = self::targets($paths);
        foreach (preg_split('/\R/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$zone,$label,$target] = array_map('trim', array_pad(explode('|', $line, 3), 3, ''));
            if (($zone === 'mobil' && (count($items[$zone] ?? []) >= 5 || mb_strlen($label) > 12)) || ! in_array($zone, ['üst', 'alt', 'menü', 'ürünler', 'mobil'], true) || ! $label || mb_strlen($label) > 32 || ! isset($targets[$target]) || isset($items[$zone][$target])) {
                if (! $strict) {
                    continue;
                }
                throw ValidationException::withMessages(['navigation' => 'Bölge, başlık ve bağlantıyı kontrol edin. Her hedefi bir bölgede yalnızca bir kez kullanın.']);
            }
            $items[$zone][$target] = $label;
        }

        return $items;
    }
}
