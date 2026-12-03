<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class InvitationImageOptimizer
{
    private const MAX_EDGE = 2400;

    private const MAX_DECODED_PIXELS = 40000000;

    public function optimize(UploadedFile $file): ?string
    {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $image = getimagesize($file->getRealPath());
        if ($image === false) {
            throw new RuntimeException('Gambar tidak dapat dibaca untuk optimasi.');
        }

        $mime = $image['mime'] ?? '';
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }
        if ($mime === 'image/webp' && ! function_exists('imagewebp')) {
            return null;
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = exif_read_data($file->getRealPath(), 'IFD0', true, false);
            $orientation = $exif['IFD0']['Orientation'] ?? 1;
            if ($orientation !== 1) {
                return null;
            }
        }

        [$width, $height] = $image;
        if ($width < 1 || $height < 1 || $width * $height > self::MAX_DECODED_PIXELS) {
            return null;
        }

        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new RuntimeException('Gambar tidak dapat dibaca untuk optimasi.');
        }

        $source = imagecreatefromstring($contents);
        if ($source === false) {
            throw new RuntimeException('Format gambar tidak dapat diproses.');
        }

        $scale = min(1, self::MAX_EDGE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($mime !== 'image/jpeg') {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        }

        try {
            if (! imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height)) {
                throw new RuntimeException('Gambar tidak dapat di-resize.');
            }

            ob_start();
            try {
                $encoded = match ($mime) {
                    'image/jpeg' => imagejpeg($target, null, 84),
                    'image/png' => imagepng($target, null, 6),
                    'image/webp' => imagewebp($target, null, 82),
                };
                $optimized = ob_get_contents();
            } finally {
                ob_end_clean();
            }
        } finally {
            imagedestroy($source);
            imagedestroy($target);
        }

        return $encoded && is_string($optimized) && strlen($optimized) < $file->getSize()
            ? $optimized
            : null;
    }
}
