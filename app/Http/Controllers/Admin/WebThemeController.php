<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VillageTheme;
use App\Support\TenantExtensionPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use ZipArchive;

class WebThemeController extends Controller
{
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
        $extracted = $this->extractAndValidateTheme($temporaryPath, (string) ($village['slug'] ?? ''));

        if (! $extracted['status']) {
            throw ValidationException::withMessages(['theme' => $extracted['message']]);
        }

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

    private function extractAndValidateTheme(string $zipPath, string $villageSlug): array
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            return ['status' => false, 'message' => 'Berkas tema tidak valid.'];
        }

        $manifestContents = null;
        $safeRoot = null;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($index));

            if (str_starts_with($name, '/') || str_contains($name, '../') || str_contains($name, '..\\')) {
                $zip->close();

                return ['status' => false, 'message' => 'Tema mengandung path berbahaya.'];
            }

            if (preg_match('/(?:^|\/)theme\.json$/', $name) === 1) {
                $manifestContents = $zip->getFromIndex($index);
                $safeRoot = trim(Str::beforeLast($name, '/theme.json'), '/');
                break;
            }
        }

        if (! is_string($manifestContents)) {
            $zip->close();

            return ['status' => false, 'message' => 'Tema tidak memiliki theme.json.'];
        }

        $manifest = json_decode($manifestContents, true);
        $zip->close();

        if (! is_array($manifest) || ! $this->isValidManifest($manifest)) {
            return ['status' => false, 'message' => 'Manifest tema tidak valid atau kontrak NextSID tidak didukung.'];
        }

        $slug = Str::slug((string) ($manifest['slug'] ?? ''));

        if ($slug === '' || $slug === 'nextsid-ui') {
            return ['status' => false, 'message' => 'Slug tema tidak valid atau bertabrakan dengan tema sistem.'];
        }

        $themeDirectory = app(TenantExtensionPaths::class)->forVillage($villageSlug)['themes'];
        $destination = Storage::disk('public')->path($themeDirectory.'/'.$slug);
        File::ensureDirectoryExists(dirname($destination));

        if (File::exists($destination)) {
            File::deleteDirectory($destination);
        }

        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            return ['status' => false, 'message' => 'Berkas tema tidak dapat dibuka.'];
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($index));

            if ($safeRoot !== null && $safeRoot !== '') {
                $name = Str::after($name, $safeRoot.'/');
            }

            if ($name === '' || str_ends_with($name, '/') || str_contains($name, '../') || str_starts_with($name, '../')) {
                continue;
            }

            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if (! in_array($extension, ['json', 'css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'woff', 'woff2'], true)) {
                $zip->close();
                File::deleteDirectory($destination);

                return ['status' => false, 'message' => 'Tema mengandung tipe berkas yang tidak diizinkan.'];
            }
        }

        $rootPrefix = $safeRoot === null || $safeRoot === '' ? '' : $safeRoot.'/';

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($index));

            if (! str_starts_with($name, $rootPrefix) || str_ends_with($name, '/')) {
                continue;
            }

            $relativeName = $rootPrefix === '' ? $name : Str::after($name, $rootPrefix);

            if ($relativeName === '' || str_contains($relativeName, '../')) {
                continue;
            }

            $target = $destination.'/'.$relativeName;
            File::ensureDirectoryExists(dirname($target));
            $contents = $zip->getFromIndex($index);

            if (is_string($contents)) {
                File::put($target, $contents);
            }
        }

        $zip->close();

        return ['status' => true, 'slug' => $slug];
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
