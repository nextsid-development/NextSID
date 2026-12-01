<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VillageTheme;
use App\Support\TenantExtensionPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use ZipArchive;

class WebThemeController extends Controller
{
    private const MAX_THEME_ARCHIVE_ENTRIES = 1000;

    private const MAX_THEME_ARCHIVE_ENTRY_BYTES = 10485760;

    private const MAX_THEME_ARCHIVE_EXPANDED_BYTES = 104857600;

    private const MAX_THEME_MANIFEST_BYTES = 1048576;

    public function index(Request $request): View
    {
        $this->tenantExtensionPaths($request, create: true);
        $category = trim((string) $request->query('kategori', ''));
        $isAdministrator = $request->user()?->isVillageAdministrator() ?? false;

        $themes = VillageTheme::query()
            ->when(! $isAdministrator, fn ($query) => $query->where('slug', 'nextsid-ui'))
            ->when(in_array($category, ['umum', 'premium'], true), fn ($query) => $query->where('category', $category))
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.web.themes.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'themes' => $themes,
            'category' => $category,
            'isAdministrator' => $isAdministrator,
        ]);
    }

    public function uploadForm(Request $request): View
    {
        return view('admin.web.themes.upload', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'theme' => ['required', 'file', 'mimetypes:application/zip,application/x-zip-compressed', 'max:51200'],
        ]);

        $uploaded = $data['theme'];
        $temporaryPath = $uploaded->getRealPath();

        if (! is_string($temporaryPath) || ! is_file($temporaryPath)) {
            throw ValidationException::withMessages(['theme' => 'Berkas tema tidak dapat dibaca.']);
        }

        $village = $request->attributes->get('village', []);
        $this->tenantExtensionPaths($request, create: true);
        $this->extractAndValidateTheme($temporaryPath, (string) ($village['slug'] ?? ''));

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/tema')
            ->with('status', 'Tema berhasil diunggah. Jalankan Pindai untuk mendaftarkannya ke katalog desa.');
    }

    public function scan(Request $request): RedirectResponse
    {
        $disk = Storage::disk('public');
        $paths = $this->tenantExtensionPaths($request, create: true);
        $themeRoot = $disk->path($paths['themes']);
        if (! is_dir($themeRoot)) {
            File::ensureDirectoryExists($themeRoot);

            return back()->with('status', 'Pemindaian selesai. Tidak ada tema berkontrak baru yang ditemukan.');
        }

        $directories = File::directories($themeRoot);
        $registered = 0;

        foreach ($directories as $directory) {
            $manifestPath = $directory.'/theme.json';

            if (! is_file($manifestPath)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);

            if (! is_array($manifest) || ! $this->isValidManifest($manifest)) {
                continue;
            }

            $cssPath = data_get($manifest, 'assets.css');
            if ($cssPath !== null && ! File::exists($directory.'/'.$cssPath)) {
                continue;
            }

            $slug = Str::slug((string) ($manifest['slug'] ?? basename($directory)));

            if ($slug === '' || $slug === 'nextsid-ui') {
                continue;
            }

            $relativePath = $paths['themes'].'/'.$slug;
            $existing = VillageTheme::query()->where('slug', $slug)->first();
            $values = [
                'name' => (string) ($manifest['name'] ?? $slug),
                'slug' => $slug,
                'category' => in_array($manifest['category'] ?? null, ['umum', 'premium'], true) ? $manifest['category'] : 'umum',
                'version' => (string) ($manifest['version'] ?? '1.0.0'),
                'description' => (string) ($manifest['description'] ?? 'Tema tambahan NextSID.'),
                'path' => $relativePath,
                'thumbnail_path' => ! empty($manifest['thumbnail'])
                    ? $relativePath.'/'.ltrim((string) $manifest['thumbnail'], '/')
                    : null,
                'is_system' => false,
                'options' => is_array($manifest['options'] ?? null) ? $manifest['options'] : [],
                'manifest' => $manifest,
            ];

            if ($existing) {
                $existing->update($values);
            } else {
                VillageTheme::query()->create($values);
            }

            $registered++;
        }

        if ($registered === 0) {
            return back()->with('status', 'Pemindaian selesai. Tidak ada tema berkontrak baru yang ditemukan.');
        }

        return back()->with('status', "Pemindaian selesai. {$registered} tema didaftarkan.");
    }

    public function activate(Request $request, VillageTheme $theme): RedirectResponse
    {
        if (! $theme->is_system && ! $this->isExecutableTheme($theme)) {
            throw ValidationException::withMessages([
                'theme' => 'Tema tambahan belum memiliki kontrak eksekusi NextSID yang aman dan tidak dapat diaktifkan.',
            ]);
        }

        VillageTheme::query()->whereKeyNot($theme->id)->update(['is_active' => false]);
        $theme->update(['is_active' => true]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/tema')
            ->with('status', 'Tema '.$theme->name.' berhasil diaktifkan.');
    }

    public function settings(Request $request, VillageTheme $theme): View
    {
        abort_unless($request->user()?->isVillageAdministrator() || $theme->slug === 'nextsid-ui', 403);

        if ($theme->is_system) {
            return view('admin.web.themes.settings', [
                'village' => $request->attributes->get('village'),
                'adminPath' => $request->attributes->get('admin_path'),
                'theme' => $theme,
                'options' => [
                    ['key' => 'display_name', 'label' => 'Nama tampilan', 'type' => 'text', 'value' => $theme->options['display_name'] ?? $theme->name],
                    ['key' => 'accent_color', 'label' => 'Warna aksen', 'type' => 'color', 'value' => $theme->options['accent_color'] ?? '#206bc4'],
                    ['key' => 'event_banner_enabled', 'label' => 'Aktifkan banner hari perayaan', 'type' => 'checkbox', 'value' => $theme->options['event_banner_enabled'] ?? true],
                    ['key' => 'event_banner_image', 'label' => 'Gambar banner hari perayaan', 'type' => 'file'],
                ],
            ]);
        }

        $options = is_array($theme->manifest['options'] ?? null)
            ? $theme->manifest['options']
            : [];

        return view('admin.web.themes.settings', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'theme' => $theme,
            'options' => $options,
        ]);
    }

    public function updateSettings(Request $request, VillageTheme $theme): RedirectResponse
    {
        abort_unless($request->user()?->isVillageAdministrator() || $theme->slug === 'nextsid-ui', 403);

        if ($theme->is_system) {
            $data = $request->validate([
                'options' => ['nullable', 'array'],
                'options.display_name' => ['nullable', 'string', 'max:150'],
                'options.accent_color' => ['nullable', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
                'options.event_banner_enabled' => ['nullable', 'boolean'],
                'options.event_banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ]);

            $options = $theme->options ?? [];
            $submittedOptions = $data['options'] ?? [];
            $options['display_name'] = $submittedOptions['display_name'] ?? $options['display_name'] ?? $theme->name;
            $options['accent_color'] = $submittedOptions['accent_color'] ?? $options['accent_color'] ?? '#206bc4';
            $options['event_banner_enabled'] = $request->exists('options.event_banner_enabled')
                ? $request->boolean('options.event_banner_enabled')
                : (bool) ($options['event_banner_enabled'] ?? true);

            $oldImagePath = $options['event_banner_image_path'] ?? null;
            $newImagePath = null;
            $image = $request->file('options.event_banner_image');

            if ($image !== null) {
                $villageSlug = (string) data_get($request->attributes->get('village'), 'slug');
                $newImagePath = $image->storePublicly('public-hero/'.$villageSlug, 'public');

                if (! is_string($newImagePath)) {
                    throw new RuntimeException('Gambar banner gagal disimpan.');
                }

                $options['event_banner_image_path'] = $newImagePath;
            }

            $theme->update(['options' => $options]);

            $imageDirectory = 'public-hero/'.data_get($request->attributes->get('village'), 'slug').'/';
            if (
                is_string($oldImagePath)
                && $newImagePath !== null
                && $oldImagePath !== $newImagePath
                && str_starts_with($oldImagePath, $imageDirectory)
                && Storage::disk('public')->exists($oldImagePath)
                && ! Storage::disk('public')->delete($oldImagePath)
            ) {
                throw new RuntimeException('Gambar lama tersimpan, tetapi gagal dihapus setelah penggantian.');
            }

            return redirect()
                ->to($request->attributes->get('admin_path').'/admin-web/tema/'.$theme->id.'/pengaturan')
                ->with('status', 'Pengaturan tema berhasil disimpan.');
        }

        $rawOptions = $request->validate([
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:500'],
        ])['options'] ?? [];

        $theme->update(['options' => $rawOptions]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/tema/'.$theme->id.'/pengaturan')
            ->with('status', 'Pengaturan tema berhasil disimpan.');
    }

    public function destroy(Request $request, VillageTheme $theme): RedirectResponse
    {
        if ($theme->is_system) {
            throw ValidationException::withMessages(['theme' => 'Tema sistem tidak dapat dihapus.']);
        }

        if ($theme->is_active) {
            throw ValidationException::withMessages(['theme' => 'Tema aktif tidak dapat dihapus.']);
        }

        if ($theme->path) {
            Storage::disk('public')->deleteDirectory($theme->path);
        }

        $theme->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/tema')
            ->with('status', 'Tema berhasil dihapus.');
    }

    private function extractAndValidateTheme(string $zipPath, string $villageSlug): void
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw ValidationException::withMessages(['theme' => 'Berkas tema tidak valid.']);
        }

        $staging = null;

        try {
            if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_THEME_ARCHIVE_ENTRIES) {
                throw ValidationException::withMessages(['theme' => 'Tema harus berisi 1 hingga 1.000 entri berkas.']);
            }

            $entries = [];
            $seenNames = [];
            $manifestIndexes = [];
            $expandedBytes = 0;

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                $rawName = $zip->getNameIndex($index);

                if (! is_array($stat) || ! is_string($rawName) || ! isset($stat['size'], $stat['comp_size'])) {
                    throw ValidationException::withMessages(['theme' => 'Tema berisi entri ZIP yang tidak dapat dibaca.']);
                }

                $name = str_replace('\\', '/', $rawName);

                if (! $this->isSafeThemeArchivePath($name)) {
                    throw ValidationException::withMessages(['theme' => 'Tema mengandung path berbahaya.']);
                }

                $nameKey = strtolower($name);
                if (isset($seenNames[$nameKey])) {
                    throw ValidationException::withMessages(['theme' => 'Tema mengandung nama berkas duplikat.']);
                }
                $seenNames[$nameKey] = true;

                $size = (int) $stat['size'];
                $compressedSize = (int) $stat['comp_size'];

                if ($size < 0 || $compressedSize < 0 || $size > self::MAX_THEME_ARCHIVE_ENTRY_BYTES) {
                    throw ValidationException::withMessages(['theme' => 'Ukuran salah satu berkas tema melebihi batas 10 MB.']);
                }

                $expandedBytes += $size;
                if ($expandedBytes > self::MAX_THEME_ARCHIVE_EXPANDED_BYTES) {
                    throw ValidationException::withMessages(['theme' => 'Ukuran total tema setelah diekstrak melebihi batas 100 MB.']);
                }

                if (preg_match('/(?:^|\/)theme\.json$/', $name) === 1) {
                    $manifestIndexes[] = $index;
                }

                $entries[] = [
                    'index' => $index,
                    'name' => $name,
                    'raw_name' => $rawName,
                    'size' => $size,
                ];
            }

            if (count($manifestIndexes) !== 1) {
                throw ValidationException::withMessages(['theme' => 'Tema harus memiliki tepat satu berkas theme.json.']);
            }

            $manifestIndex = $manifestIndexes[0];
            $manifestEntry = $entries[$manifestIndex];

            if ($manifestEntry['size'] > self::MAX_THEME_MANIFEST_BYTES) {
                throw ValidationException::withMessages(['theme' => 'Berkas manifest tema melebihi batas 1 MB.']);
            }

            $manifestContents = $zip->getFromIndex($manifestIndex);

            if (! is_string($manifestContents) || strlen($manifestContents) !== $manifestEntry['size']) {
                throw ValidationException::withMessages(['theme' => 'Manifest tema tidak dapat dibaca dengan lengkap.']);
            }

            $manifest = json_decode($manifestContents, true);

            if (! is_array($manifest) || ! $this->isValidManifest($manifest)) {
                throw ValidationException::withMessages(['theme' => 'Manifest tema tidak valid atau kontrak NextSID tidak didukung.']);
            }

            $slug = Str::slug((string) ($manifest['slug'] ?? ''));

            if ($slug === '' || $slug === 'nextsid-ui') {
                throw ValidationException::withMessages(['theme' => 'Slug tema tidak valid atau bertabrakan dengan tema sistem.']);
            }

            $manifestName = $manifestEntry['name'];
            $safeRoot = Str::beforeLast($manifestName, '/theme.json');
            if ($safeRoot === $manifestName) {
                $safeRoot = '';
            }
            $rootPrefix = $safeRoot === '' ? '' : $safeRoot.'/';
            $allowedExtensions = ['json', 'css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'woff', 'woff2'];

            foreach ($entries as $entry) {
                if (! str_starts_with($entry['name'], $rootPrefix)) {
                    continue;
                }

                $relativeName = substr($entry['name'], strlen($rootPrefix));
                if ($relativeName === '' || str_ends_with($relativeName, '/')) {
                    continue;
                }

                $extension = strtolower(pathinfo($relativeName, PATHINFO_EXTENSION));
                if (! in_array($extension, $allowedExtensions, true)) {
                    throw ValidationException::withMessages(['theme' => 'Tema mengandung tipe berkas yang tidak diizinkan.']);
                }
            }

            $themeDirectory = app(TenantExtensionPaths::class)->forVillage($villageSlug)['themes'];
            $destination = Storage::disk('public')->path($themeDirectory.'/'.$slug);
            $parentDirectory = dirname($destination);
            File::ensureDirectoryExists($parentDirectory);

            if (! is_dir($parentDirectory)) {
                throw new RuntimeException('Folder tema tenant tidak dapat disiapkan.');
            }

            $staging = $parentDirectory.'/.'.$slug.'-staging-'.Str::random(16);
            File::ensureDirectoryExists($staging);

            if (! is_dir($staging)) {
                throw new RuntimeException('Folder staging tema tidak dapat dibuat.');
            }

            foreach ($entries as $entry) {
                if (! str_starts_with($entry['name'], $rootPrefix)) {
                    continue;
                }

                $relativeName = substr($entry['name'], strlen($rootPrefix));
                if ($relativeName === '' || str_ends_with($relativeName, '/')) {
                    continue;
                }

                $input = $zip->getStream($entry['raw_name']);
                if (! is_resource($input)) {
                    throw ValidationException::withMessages(['theme' => 'Berkas tema tidak dapat diekstrak.']);
                }

                $target = $staging.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativeName);
                File::ensureDirectoryExists(dirname($target));
                $output = fopen($target, 'xb');

                if (! is_resource($output)) {
                    fclose($input);
                    throw new RuntimeException('Berkas tema tidak dapat ditulis ke folder staging.');
                }

                try {
                    $copiedBytes = stream_copy_to_stream($input, $output, $entry['size'] + 1);
                } finally {
                    fclose($input);
                    fclose($output);
                }

                if ($copiedBytes !== $entry['size']) {
                    throw ValidationException::withMessages(['theme' => 'Berkas tema gagal diekstrak secara lengkap.']);
                }
            }

            $cssPath = data_get($manifest, 'assets.css');
            $thumbnailPath = $manifest['thumbnail'] ?? null;

            if (
                ($cssPath !== null && ! File::exists($staging.'/'.$cssPath))
                || ($thumbnailPath !== null && ! File::exists($staging.'/'.$thumbnailPath))
            ) {
                throw ValidationException::withMessages(['theme' => 'Tema tidak menyertakan berkas aset yang tercantum di manifest.']);
            }

            $this->promoteStagedTheme($staging, $destination, $slug);
        } finally {
            $zip->close();

            if ($staging !== null && File::isDirectory($staging) && ! File::deleteDirectory($staging)) {
                Log::critical('Failed to remove a staged tenant theme directory.', [
                    'path' => $staging,
                ]);
            }
        }
    }

    private function isSafeThemeArchivePath(string $name): bool
    {
        if (
            $name === ''
            || str_starts_with($name, '/')
            || str_contains($name, "\0")
            || str_contains($name, '//')
            || preg_match('/[<>:"|?*\x00-\x1f]/', $name) === 1
        ) {
            return false;
        }

        foreach (explode('/', rtrim($name, '/')) as $segment) {
            if (
                $segment === ''
                || $segment === '.'
                || $segment === '..'
                || str_ends_with($segment, '.')
                || str_ends_with($segment, ' ')
            ) {
                return false;
            }
        }

        return true;
    }

    private function promoteStagedTheme(string $staging, string $destination, string $slug): void
    {
        $previousDirectory = null;

        if (File::exists($destination)) {
            $previousDirectory = dirname($destination).'/.'.$slug.'-previous-'.Str::random(16);

            if (! File::moveDirectory($destination, $previousDirectory)) {
                throw new RuntimeException('Tema lama tidak dapat dipindahkan untuk penggantian yang aman.');
            }
        }

        if (! File::moveDirectory($staging, $destination)) {
            if ($previousDirectory !== null && ! File::moveDirectory($previousDirectory, $destination)) {
                Log::critical('Failed to restore the previous tenant theme after a staging promotion failure.', [
                    'path' => $previousDirectory,
                    'destination' => $destination,
                ]);

                throw new RuntimeException('Tema baru gagal dipasang dan tema lama tidak dapat dipulihkan.');
            }

            throw new RuntimeException('Tema tervalidasi gagal dipindahkan ke folder aktif.');
        }

        if ($previousDirectory !== null && ! File::deleteDirectory($previousDirectory)) {
            throw new RuntimeException('Tema baru berhasil dipasang, tetapi folder tema lama gagal dibersihkan.');
        }
    }

    private function isValidManifest(array $manifest): bool
    {
        $css = data_get($manifest, 'assets.css');
        $thumbnail = $manifest['thumbnail'] ?? null;

        return ($manifest['contract'] ?? null) === 'nextsid-theme/v1'
            && ($manifest['engine'] ?? null) === 'safe-assets'
            && is_string($manifest['name'] ?? null)
            && trim((string) $manifest['name']) !== ''
            && is_string($manifest['slug'] ?? null)
            && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', (string) $manifest['slug']) === 1
            && ($css === null || $this->isSafeThemeAssetPath($css, ['css']))
            && ($thumbnail === null || $this->isSafeThemeAssetPath($thumbnail, ['png', 'jpg', 'jpeg', 'webp', 'svg']));
    }

    private function isExecutableTheme(VillageTheme $theme): bool
    {
        return ($theme->manifest['contract'] ?? null) === 'nextsid-theme/v1'
            && ($theme->manifest['engine'] ?? null) === 'safe-assets';
    }

    /**
     * @param  list<string>  $extensions
     */
    private function isSafeThemeAssetPath(mixed $path, array $extensions): bool
    {
        if (! is_string($path) || preg_match('/\A[a-zA-Z0-9_-]+(?:\/[a-zA-Z0-9_-]+)*\.[a-zA-Z0-9]+\z/', $path) !== 1) {
            return false;
        }

        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true);
    }

    private function tenantExtensionPaths(Request $request, bool $create = false): array
    {
        $villageSlug = (string) data_get($request->attributes->get('village'), 'slug');
        $paths = app(TenantExtensionPaths::class);

        return $create ? $paths->ensure($villageSlug) : $paths->forVillage($villageSlug);
    }
}
