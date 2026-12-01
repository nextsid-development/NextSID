<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PublicWebpImages
{
    private const ENCODER_VERSION = 'lossless-v1';

    private const MAX_FILE_BYTES = 26214400;

    private const MAX_PIXELS = 12000000;

    public function url(?string $path): string
    {
        $originalUrl = asset('storage/'.ltrim((string) $path, '/'));
        $village = request()->attributes->get('village');

        if (
            ! is_string($path)
            || $path === ''
            || ! is_array($village)
            || ! is_string($village['slug'] ?? null)
            || ! extension_loaded('gd')
            || ! function_exists('imagewebp')
            || ! defined('IMG_WEBP_LOSSLESS')
            || ! $this->isSupportedPath($village['slug'], $path)
        ) {
            return $originalUrl;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return $originalUrl;
        }

        $version = $this->version($disk->lastModified($path), $disk->size($path));
        $token = rtrim(strtr(base64_encode(json_encode([
            'path' => $path,
            'version' => $version,
        ], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $homePath = rtrim((string) request()->attributes->get('village_home_path'), '/');

        return $homePath.'/media/webp/'.$token;
    }

    public function response(Request $request, string $token): Response
    {
        $decoded = base64_decode(strtr($token, '-_', '+/'), true);
        $payload = is_string($decoded) ? json_decode($decoded, true) : null;
        $village = $request->attributes->get('village');
        $path = is_array($payload) ? ($payload['path'] ?? null) : null;

        abort_unless(
            is_array($village)
                && is_string($village['slug'] ?? null)
                && is_string($path)
                && $this->isSupportedPath($village['slug'], $path),
            404,
        );

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $version = $this->version($disk->lastModified($path), $disk->size($path));
        abort_unless(
            is_string($payload['version'] ?? null)
                && hash_equals($version, $payload['version']),
            404,
        );

        $original = $disk->get($path);
        $info = @getimagesizefromstring($original);
        abort_if($info === false, 404);

        $mime = $info['mime'] ?? 'application/octet-stream';
        if (
            ! str_contains($request->header('Accept', ''), 'image/webp')
            || ! extension_loaded('gd')
            || ! function_exists('imagewebp')
            || ! defined('IMG_WEBP_LOSSLESS')
            || $disk->size($path) > self::MAX_FILE_BYTES
            || ! in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)
            || $info[0] * $info[1] > self::MAX_PIXELS
            || ($mime === 'image/png' && str_contains($original, 'acTL'))
            || ($mime === 'image/gif' && $this->isAnimatedGif($original))
        ) {
            return $this->imageResponse($original, $mime, 'public, max-age=3600');
        }

        $slug = $village['slug'];
        $cacheDisk = Storage::disk('local');
        $cacheKey = hash('sha256', $path);
        $cachePath = "webp-cache/{$slug}/{$cacheKey}.webp";
        $metadataPath = "webp-cache/{$slug}/{$cacheKey}.meta";
        $metadata = $cacheDisk->exists($metadataPath)
            ? $cacheDisk->get($metadataPath)
            : null;

        if (is_string($metadata) && str_starts_with($metadata, $version."\n")) {
            if (str_ends_with($metadata, "\nwebp") && $cacheDisk->exists($cachePath)) {
                return $this->imageResponse(
                    $cacheDisk->get($cachePath),
                    'image/webp',
                    'public, max-age=31536000, immutable',
                );
            }

        }

        $webp = $this->encodeWebp($original, $mime);
        if (! $cacheDisk->put($cachePath, $webp) || ! $cacheDisk->put($metadataPath, $version."\nwebp")) {
            throw new RuntimeException('Versi WebP gagal disimpan ke cache.');
        }

        return $this->imageResponse($webp, 'image/webp', 'public, max-age=31536000, immutable');
    }

    private function isSupportedPath(string $slug, string $path): bool
    {
        if (! preg_match('/\.(?:jpe?g|png|gif)$/i', $path) || str_contains($path, '..')) {
            return false;
        }

        foreach ([
            "village-identities/{$slug}/",
            "web-articles/{$slug}/",
            "web-gallery/{$slug}/",
            "web-widgets/{$slug}/",
            "web-social-links/{$slug}/",
            "village-officials/{$slug}/",
            "public-hero/{$slug}/",
            "village-development/{$slug}/",
        ] as $directory) {
            if (str_starts_with($path, $directory)) {
                return true;
            }
        }

        return false;
    }

    private function version(int $modifiedAt, int $bytes): string
    {
        return self::ENCODER_VERSION.'-'.$modifiedAt.'-'.$bytes;
    }

    private function encodeWebp(string $original, string $mime): string
    {
        $source = @imagecreatefromstring($original);
        if ($source === false) {
            throw new RuntimeException('Gambar sumber gagal dibaca untuk dikonversi ke WebP.');
        }

        try {
            if (! imageistruecolor($source) && ! imagepalettetotruecolor($source)) {
                throw new RuntimeException('Palet warna gambar gagal dikonversi untuk WebP lossless.');
            }

            if ($mime === 'image/jpeg') {
                $orientation = $this->jpegOrientation($original);
                if ($orientation < 1 || $orientation > 8) {
                    throw new RuntimeException('Orientasi JPEG tidak didukung untuk dikonversi ke WebP.');
                }
                if (in_array($orientation, [3, 5, 6, 7, 8], true)) {
                    $angle = match ($orientation) {
                        3 => 180,
                        5, 6 => -90,
                        7, 8 => 90,
                    };
                    $rotated = imagerotate($source, $angle, 0);
                    if ($rotated === false) {
                        throw new RuntimeException('Orientasi gambar JPEG gagal diterapkan.');
                    }
                    imagedestroy($source);
                    $source = $rotated;
                }
                if ($orientation === 2 || $orientation === 5 || $orientation === 7) {
                    if (! imageflip($source, IMG_FLIP_HORIZONTAL)) {
                        throw new RuntimeException('Pencerminan orientasi JPEG gagal diterapkan.');
                    }
                } elseif ($orientation === 4 && ! imageflip($source, IMG_FLIP_VERTICAL)) {
                    throw new RuntimeException('Pencerminan orientasi JPEG gagal diterapkan.');
                }
            } else {
                imagealphablending($source, false);
                imagesavealpha($source, true);
            }

            ob_start();
            $encoded = @imagewebp($source, null, IMG_WEBP_LOSSLESS);
            $webp = ob_get_clean();

            if (! $encoded || ! is_string($webp) || $webp === '') {
                throw new RuntimeException('Gambar gagal dikonversi ke WebP lossless.');
            }

            return $webp;
        } finally {
            imagedestroy($source);
        }
    }

    private function jpegOrientation(string $contents): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $temporaryFile = tempnam(sys_get_temp_dir(), 'nextsid-webp-');
        if ($temporaryFile === false || file_put_contents($temporaryFile, $contents) === false) {
            throw new RuntimeException('JPEG sementara tidak dapat dibaca untuk memeriksa orientasi.');
        }

        try {
            $metadata = @exif_read_data($temporaryFile, 'IFD0', true);

            return (int) ($metadata['IFD0']['Orientation'] ?? 1);
        } finally {
            if (is_file($temporaryFile) && ! unlink($temporaryFile)) {
                throw new RuntimeException('File sementara pemeriksaan gambar gagal dihapus.');
            }
        }
    }

    private function isAnimatedGif(string $contents): bool
    {
        if (strlen($contents) < 13) {
            return false;
        }

        $offset = 13;
        $screenPacked = ord($contents[10]);
        if (($screenPacked & 0x80) !== 0) {
            $offset += 3 * (2 << ($screenPacked & 0x07));
        }

        $imageCount = 0;
        $length = strlen($contents);
        while ($offset < $length) {
            $blockType = ord($contents[$offset++]);

            if ($blockType === 0x3B) {
                return false;
            }

            if ($blockType === 0x21) {
                if ($offset >= $length) {
                    return false;
                }
                $offset++;
                if (! $this->skipGifSubBlocks($contents, $offset)) {
                    return false;
                }

                continue;
            }

            if ($blockType !== 0x2C || $offset + 9 > $length) {
                return false;
            }

            $imageCount++;
            if ($imageCount > 1) {
                return true;
            }

            $imagePacked = ord($contents[$offset + 8]);
            $offset += 9;
            if (($imagePacked & 0x80) !== 0) {
                $offset += 3 * (2 << ($imagePacked & 0x07));
            }
            if ($offset >= $length) {
                return false;
            }
            $offset++;

            if (! $this->skipGifSubBlocks($contents, $offset)) {
                return false;
            }
        }

        return false;
    }

    private function skipGifSubBlocks(string $contents, int &$offset): bool
    {
        $length = strlen($contents);
        while ($offset < $length) {
            $blockLength = ord($contents[$offset++]);
            if ($blockLength === 0) {
                return true;
            }
            $offset += $blockLength;
            if ($offset > $length) {
                return false;
            }
        }

        return false;
    }

    private function imageResponse(string $contents, string $mime, string $cacheControl): Response
    {
        return response($contents)
            ->header('Content-Type', $mime)
            ->header('Cache-Control', $cacheControl)
            ->header('Vary', 'Accept')
            ->header('X-Content-Type-Options', 'nosniff')
            ->setEtag(hash('sha256', $contents));
    }
}
