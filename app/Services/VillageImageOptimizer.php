<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VillageImageOptimizer
{
    private const MAX_DIMENSION = 880;

    private const MAX_FILE_BYTES = 26214400;

    private const MAX_PIXELS = 12000000;

    /**
     * @return array{items: list<array{token: string, label: string, path: string, width: int|null, height: int|null, bytes: int, backup: bool, optimizable: bool, status: string}>, current_page: int, last_page: int, total: int}
     */
    public function images(string $slug, int $page = 1): array
    {
        $disk = Storage::disk('public');
        $files = $this->imageFiles($slug);
        $perPage = 50;
        $total = count($files);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $lastPage);
        $rows = [];

        foreach (array_slice($files, ($page - 1) * $perPage, $perPage) as $file) {
            $path = $file['path'];
            $label = $file['label'];
            $bytes = $disk->size($path);
            $backup = $this->backupPath($slug, $path);
            $width = null;
            $height = null;
            $status = 'Jenis gambar belum didukung untuk optimasi.';
            $optimizable = false;

            if ($bytes > self::MAX_FILE_BYTES) {
                $status = 'Ukuran berkas melebihi batas proses 25 MB.';
            } else {
                $imageData = $disk->get($path);
                $info = @getimagesizefromstring($imageData);

                if ($info !== false) {
                    $width = $info[0];
                    $height = $info[1];
                    $mime = $info['mime'] ?? '';

                    if (! in_array($mime, ['image/jpeg', 'image/png'], true)) {
                        $status = 'Hanya JPEG dan PNG yang dapat dioptimasi.';
                    } elseif ($width * $height > self::MAX_PIXELS) {
                        $status = 'Resolusi gambar melebihi batas proses yang aman.';
                    } elseif ($mime === 'image/png' && str_contains($imageData, 'acTL')) {
                        $status = 'PNG animasi tidak diubah agar animasi tetap utuh.';
                    } elseif (Storage::disk('local')->exists($backup)) {
                        $status = 'Salinan asli tersedia untuk dipulihkan.';
                    } elseif ($width <= self::MAX_DIMENSION && $height <= self::MAX_DIMENSION) {
                        $status = 'Ukuran gambar sudah sesuai.';
                    } elseif (! extension_loaded('gd')) {
                        $status = 'Ekstensi GD PHP belum aktif.';
                    } else {
                        $status = 'Siap dioptimasi.';
                        $optimizable = true;
                    }
                } else {
                    $status = 'Berkas tidak dapat dibaca sebagai gambar.';
                }
            }

            $rows[] = [
                'token' => hash('sha256', $path),
                'label' => $label,
                'path' => $path,
                'width' => $width,
                'height' => $height,
                'bytes' => $bytes,
                'backup' => Storage::disk('local')->exists($backup),
                'optimizable' => $optimizable,
                'status' => $status,
            ];
        }

        return [
            'items' => $rows,
            'current_page' => $page,
            'last_page' => $lastPage,
            'total' => $total,
        ];
    }

    public function pathForToken(string $slug, string $token): ?string
    {
        foreach ($this->imageFiles($slug) as $file) {
            if (hash_equals(hash('sha256', $file['path']), $token)) {
                return $file['path'];
            }
        }

        return null;
    }

    public function optimize(string $slug, string $path): string
    {
        if (! extension_loaded('gd')) {
            abort(503, 'Optimasi gambar memerlukan ekstensi GD PHP.');
        }

        $disk = Storage::disk('public');
        $backupDisk = Storage::disk('local');
        $this->assertTenantPath($slug, $path);

        if (! $disk->exists($path)) {
            abort(404);
        }

        $bytes = $disk->size($path);
        if ($bytes > self::MAX_FILE_BYTES) {
            abort(422, 'Berkas melebihi batas optimasi 25 MB.');
        }

        $original = $disk->get($path);
        $info = @getimagesizefromstring($original);
        if ($info === false || ! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
            abort(422, 'Hanya gambar JPEG dan PNG yang dapat dioptimasi.');
        }

        $width = $info[0];
        $height = $info[1];
        if ($width <= self::MAX_DIMENSION && $height <= self::MAX_DIMENSION) {
            return 'Ukuran gambar sudah sesuai; tidak ada perubahan.';
        }
        if ($width * $height > self::MAX_PIXELS) {
            abort(422, 'Resolusi gambar terlalu besar untuk diproses dengan aman.');
        }
        if ($info['mime'] === 'image/png' && str_contains($original, 'acTL')) {
            abort(422, 'Gambar PNG animasi tidak dapat dioptimasi tanpa menghilangkan animasinya.');
        }

        $orientation = $info['mime'] === 'image/jpeg' ? $this->jpegOrientation($original) : 1;
        if (! in_array($orientation, [1, 3, 6, 8], true)) {
            abort(422, 'Orientasi JPEG ini belum didukung; gambar asli tidak diubah.');
        }

        $source = imagecreatefromstring($original);
        if ($source === false) {
            abort(422, 'Gambar tidak dapat didekode oleh GD.');
        }

        if ($orientation !== 1) {
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
            };
            $oriented = imagerotate($source, $angle, 0);
            imagedestroy($source);
            if ($oriented === false) {
                abort(422, 'Orientasi gambar tidak dapat diproses.');
            }
            $source = $oriented;
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(self::MAX_DIMENSION / $sourceWidth, self::MAX_DIMENSION / $sourceHeight);
        $targetWidth = max(1, (int) round($sourceWidth * $scale));
        $targetHeight = max(1, (int) round($sourceHeight * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($target === false) {
            imagedestroy($source);
            abort(422, 'Ruang pemrosesan gambar tidak mencukupi.');
        }

        if ($info['mime'] === 'image/png') {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        }

        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);

        ob_start();
        $encoded = $info['mime'] === 'image/jpeg'
            ? imagejpeg($target, null, 85)
            : imagepng($target, null, 8);
        $optimized = ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);

        if (! $encoded || ! is_string($optimized) || $optimized === '') {
            abort(500, 'Gambar hasil optimasi gagal dibuat.');
        }
        if (strlen($optimized) >= strlen($original)) {
            return 'Ukuran hasil tidak lebih kecil; gambar asli dipertahankan.';
        }

        $backup = $this->backupPath($slug, $path);
        if ($backupDisk->exists($backup)) {
            abort(409, 'Salinan asli sudah tersedia. Pulihkan dahulu sebelum optimasi ulang.');
        }
        if (! $backupDisk->put($backup, $original)) {
            throw new RuntimeException('Salinan gambar asli gagal disimpan; gambar tidak diubah.');
        }
        if (! $disk->put($path, $optimized)) {
            throw new RuntimeException('Gambar hasil optimasi gagal disimpan; salinan asli tersedia untuk pemulihan.');
        }

        $savedPercent = (int) round((1 - strlen($optimized) / strlen($original)) * 100);

        return "Gambar diubah ke {$targetWidth} × {$targetHeight} px; ukuran berkurang {$savedPercent}%. Salinan asli disimpan.";
    }

    public function restore(string $slug, string $path): string
    {
        $this->assertTenantPath($slug, $path);

        $backupDisk = Storage::disk('local');
        $backup = $this->backupPath($slug, $path);
        if (! $backupDisk->exists($backup)) {
            abort(404, 'Salinan asli tidak ditemukan.');
        }

        $original = $backupDisk->get($backup);
        if (! Storage::disk('public')->put($path, $original)) {
            throw new RuntimeException('Gambar asli gagal dipulihkan; salinan cadangan tetap tersedia.');
        }
        if (! $backupDisk->delete($backup)) {
            throw new RuntimeException('Gambar berhasil dipulihkan, tetapi salinan cadangan gagal dihapus.');
        }

        return 'Gambar asli berhasil dipulihkan.';
    }

    public function forgetBackup(string $slug, string $path): void
    {
        $this->assertTenantPath($slug, $path);

        $backupDisk = Storage::disk('local');
        $backup = $this->backupPath($slug, $path);
        if ($backupDisk->exists($backup) && ! $backupDisk->delete($backup)) {
            throw new RuntimeException('Salinan gambar privat gagal dibersihkan.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function directories(string $slug): array
    {
        return [
            "village-identities/{$slug}" => 'Identitas Desa',
            "web-articles/{$slug}" => 'Artikel',
            "web-gallery/{$slug}" => 'Galeri',
            "web-widgets/{$slug}" => 'Widget',
            "web-social-links/{$slug}" => 'Media Sosial',
        ];
    }

    /**
     * @return list<array{path: string, label: string}>
     */
    private function imageFiles(string $slug): array
    {
        $files = [];

        foreach ($this->directories($slug) as $directory => $label) {
            foreach (Storage::disk('public')->files($directory) as $path) {
                if (preg_match('/\.(?:jpe?g|png|gif|webp)$/i', $path)) {
                    $files[] = [
                        'path' => $path,
                        'label' => $label.' / '.basename($path),
                    ];
                }
            }
        }

        usort($files, fn (array $first, array $second): int => strcmp($first['label'], $second['label']));

        return $files;
    }

    private function backupPath(string $slug, string $path): string
    {
        return "image-optimization/{$slug}/".hash('sha256', $path).'.original';
    }

    private function assertTenantPath(string $slug, string $path): void
    {
        foreach (array_keys($this->directories($slug)) as $directory) {
            if (str_starts_with($path, $directory.'/') && ! str_contains($path, '..')) {
                return;
            }
        }

        abort(404);
    }

    private function jpegOrientation(string $contents): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $temporaryFile = tempnam(sys_get_temp_dir(), 'nextsid-image-');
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
}
