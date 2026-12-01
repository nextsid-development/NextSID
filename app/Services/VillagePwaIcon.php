<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VillagePwaIcon
{
    private const MAX_PIXELS = 12000000;

    public function generate(?string $logoPath, int $size): ?string
    {
        if (! in_array($size, [192, 512], true)) {
            throw new \InvalidArgumentException('Ukuran ikon PWA tidak didukung.');
        }

        if (! filled($logoPath) || ! Storage::disk('public')->exists($logoPath)) {
            return null;
        }

        $original = Storage::disk('public')->get($logoPath);
        $info = @getimagesizefromstring($original);

        if ($info === false || ($info[0] * $info[1]) > self::MAX_PIXELS) {
            return null;
        }

        $source = @imagecreatefromstring($original);

        if ($source === false) {
            return null;
        }

        $canvas = imagecreatetruecolor($size, $size);

        if ($canvas === false) {
            imagedestroy($source);
            throw new RuntimeException('Ruang pemrosesan ikon PWA tidak mencukupi.');
        }

        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 244, 246, 250));
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $logoBounds = $size * 0.68;
        $scale = min($logoBounds / $sourceWidth, $logoBounds / $sourceHeight);
        $logoWidth = max(1, (int) round($sourceWidth * $scale));
        $logoHeight = max(1, (int) round($sourceHeight * $scale));
        $logoX = (int) floor(($size - $logoWidth) / 2);
        $logoY = (int) floor(($size - $logoHeight) / 2);

        imagealphablending($canvas, true);
        $resampled = imagecopyresampled(
            $canvas,
            $source,
            $logoX,
            $logoY,
            0,
            0,
            $logoWidth,
            $logoHeight,
            $sourceWidth,
            $sourceHeight,
        );

        ob_start();
        $encoded = $resampled && imagepng($canvas, null, 8);
        $png = ob_get_clean();
        imagedestroy($source);
        imagedestroy($canvas);

        if (! $encoded || ! is_string($png) || $png === '') {
            throw new RuntimeException('Ikon PWA gagal dibuat.');
        }

        return $png;
    }
}
