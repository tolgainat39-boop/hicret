<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class Navigation
{
    public const TARGETS = ['/' => 'Ana sayfa', '/katalog' => 'Tüm ürünler', '/katalog?sale=1' => 'Kampanyalar', '/iletisim' => 'İletişim', '/takip' => 'Sipariş takibi', '/rehber' => 'Satın alma rehberleri', '/liste/favorites' => 'Favoriler', '/liste/compare' => 'Karşılaştır'];

    public static function parse(?string $value): array
    {
        $items = [];
        foreach (preg_split('/\R/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$zone,$label,$target] = array_map('trim', array_pad(explode('|', $line, 3), 3, ''));
            if (! in_array($zone, ['üst', 'alt', 'menü'], true) || ! $label || mb_strlen($label) > 32 || ! isset(self::TARGETS[$target]) || isset($items[$zone][$target])) {
                throw ValidationException::withMessages(['navigation' => 'Bölge, başlık ve bağlantıyı kontrol edin. Her hedefi bir bölgede yalnızca bir kez kullanın.']);
            }
            $items[$zone][$target] = $label;
        }

        return $items;
    }
}
