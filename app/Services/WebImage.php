<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class WebImage
{
    public static function store(UploadedFile $file, string $folder, string $disk = 'public'): string
    {
        $error = ValidationException::withMessages(['photo' => 'Geçerli bir JPEG, PNG veya WebP seçin. En fazla 12 megapiksel yükleyebilirsiniz.']);
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || max($info[0], $info[1]) > 8192 || $info[0] * $info[1] > 12000000) {
            throw $error;
        }
        $source = @imagecreatefromstring($file->get());
        if (! $source) {
            throw $error;
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7])) {
                imageflip($source, IMG_FLIP_HORIZONTAL);
            }
            $angle = match ($orientation) {
                3,4 => 180,5,8 => 90,6,7 => -90,default => 0
            };
            if ($angle) {
                $source = imagerotate($source, $angle, 0);
            }
        }
        $w = imagesx($source);
        $h = imagesy($source);
        $ratio = min(1, 1920 / max($w, $h));
        $output = imagecreatetruecolor(max(1, (int) round($ratio * $w)), max(1, (int) round($ratio * $h)));
        imagealphablending($output, false);
        imagesavealpha($output, true);
        imagecopyresampled($output, $source, 0, 0, 0, 0, imagesx($output), imagesy($output), $w, $h);
        unset($source);
        $path = $folder.'/'.bin2hex(random_bytes(20)).'.webp';
        $stream = tmpfile();
        try {
            if (! imagewebp($output, $stream, 86) || ! ftell($stream)) {
                throw $error;
            }
            rewind($stream);
            abort_unless(Storage::disk($disk)->put($path, $stream), 500);
        } finally {
            fclose($stream);
        }

        return $path;
    }
}
