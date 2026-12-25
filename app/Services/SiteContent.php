<?php

namespace App\Services;

class SiteContent
{
    public const LEGAL = ['cerez', 'gizlilik', 'kvkk', 'kullanim', 'garanti', 'teslimat', 'iade', 'on-bilgilendirme', 'mesafeli-satis'];

    public static function text(string $slug): string
    {
        $text = trim(file_get_contents(resource_path("icerik/$slug.txt")));
        if (in_array($slug, ['on-bilgilendirme', 'mesafeli-satis'], true)) {
            $text .= "\n\n".self::text('iade');
        }

        return str_replace('{oturum}', (string) config('session.lifetime'), $text);
    }

    public static function seller(object $settings): string
    {
        return implode("\n", array_filter([
            $settings->company, $settings->address, $settings->phone, $settings->email,
            'Vergi dairesi ve numarası · '.$settings->tax, 'MERSİS · '.$settings->mersis,
        ]));
    }
}
