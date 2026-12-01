<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebGalleryAlbum;
use App\Models\WebGalleryImage;
use App\Services\VillageImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class WebGalleryController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.web.gallery.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'albums' => WebGalleryAlbum::query()
                ->with(['coverImage'])
                ->withCount('images')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->albumForm($request, new WebGalleryAlbum(['is_active' => true]), false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedAlbumData($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['title']);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        WebGalleryAlbum::create($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/galeri')
            ->with('status', 'Album galeri berhasil ditambahkan.');
    }

    public function edit(Request $request, WebGalleryAlbum $album): View
    {
        return $this->albumForm($request, $album, true);
    }

    public function update(Request $request, WebGalleryAlbum $album): RedirectResponse
    {
        $data = $this->validatedAlbumData($request, $album);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['title'], $album);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $album->update($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/galeri')
            ->with('status', 'Album galeri berhasil diperbarui.');
    }

    public function destroy(Request $request, WebGalleryAlbum $album): RedirectResponse
    {
        if ($album->images()->exists()) {
            return redirect()
                ->to($request->attributes->get('admin_path').'/admin-web/galeri')
                ->with('error', 'Album belum dapat dihapus karena masih memiliki foto.');
        }

        $album->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/galeri')
            ->with('status', 'Album galeri berhasil dihapus.');
    }

    public function images(Request $request, WebGalleryAlbum $album): View
    {
        return view('admin.web.gallery.images', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'album' => $album,
            'images' => $album->images()->orderBy('sort_order')->orderBy('id')->paginate(20),
        ]);
    }

    public function createImage(Request $request, WebGalleryAlbum $album): View
    {
        return $this->imageForm($request, $album, new WebGalleryImage([
            'source_type' => 'upload',
            'is_active' => true,
        ]), false);
    }

    public function storeImage(Request $request, WebGalleryAlbum $album): RedirectResponse
    {
        $data = $this->validatedImageData($request);
        $uploadedPath = $this->storeImageFile($request, $data);
        unset($data['image']);
        $data['album_id'] = $album->id;
        $data['is_active'] = $request->boolean('is_active');
        $data['image_path'] = $uploadedPath;

        try {
            WebGalleryImage::create($data);
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                Storage::disk('public')->delete($uploadedPath);
            }

            throw $exception;
        }

        return $this->imagesRedirect($request, $album, 'Foto berhasil ditambahkan.');
    }

    public function editImage(Request $request, WebGalleryAlbum $album, WebGalleryImage $image): View
    {
        $image = $album->images()->findOrFail($image->id);

        return $this->imageForm($request, $album, $image, true);
    }

    public function updateImage(Request $request, WebGalleryAlbum $album, WebGalleryImage $image, VillageImageOptimizer $optimizer): RedirectResponse
    {
        $image = $album->images()->findOrFail($image->id);
        $data = $this->validatedImageData($request, $image);
        $oldPath = $image->image_path;
        $uploadedPath = $this->storeImageFile($request, $data);
        unset($data['image']);

        $data['image_path'] = $data['source_type'] === 'url' ? null : ($uploadedPath ?? $oldPath);
        $data['image_url'] = $data['source_type'] === 'url' ? $data['image_url'] : null;
        $data['is_active'] = $request->boolean('is_active');

        try {
            $image->update($data);
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                Storage::disk('public')->delete($uploadedPath);
            }

            throw $exception;
        }

        if ($oldPath !== null && ($uploadedPath !== null || $data['source_type'] === 'url')) {
            $this->deleteStoredImage($oldPath, $request->attributes->get('village')['slug'], $optimizer);
        }

        return $this->imagesRedirect($request, $album, 'Foto berhasil diperbarui.');
    }

    public function destroyImage(Request $request, WebGalleryAlbum $album, WebGalleryImage $image, VillageImageOptimizer $optimizer): RedirectResponse
    {
        $image = $album->images()->findOrFail($image->id);
        $oldPath = $image->image_path;
        $image->delete();

        if ($oldPath !== null) {
            $this->deleteStoredImage($oldPath, $request->attributes->get('village')['slug'], $optimizer);
        }

        return $this->imagesRedirect($request, $album, 'Foto berhasil dihapus.');
    }

    private function albumForm(Request $request, WebGalleryAlbum $album, bool $editing): View
    {
        return view('admin.web.gallery.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'album' => $album,
            'editing' => $editing,
        ]);
    }

    private function imageForm(Request $request, WebGalleryAlbum $album, WebGalleryImage $image, bool $editing): View
    {
        return view('admin.web.gallery.image-form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'album' => $album,
            'image' => $image,
            'editing' => $editing,
        ]);
    }

    /**
     * @return array{title: string, slug: string|null, description: string|null, sort_order: int, is_active?: bool, is_featured?: bool}
     */
    private function validatedAlbumData(Request $request, ?WebGalleryAlbum $album = null): array
    {
        $slugRule = Rule::unique('web_gallery_albums', 'slug');
        if ($album !== null) {
            $slugRule->ignore($album->id);
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash', $slugRule],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @return array{title: string, caption: string|null, source_type: string, image_url: string|null, sort_order: int, is_active?: bool}
     */
    private function validatedImageData(Request $request, ?WebGalleryImage $image = null): array
    {
        $fileRequired = $request->input('source_type') === 'upload'
            && ($image === null || $image->source_type !== 'upload' || $image->image_path === null);

        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'source_type' => ['required', Rule::in(['upload', 'url'])],
            'image' => [$fileRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'image_url' => ['required_if:source_type,url', 'nullable', 'url:http,https', 'max:1000'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function storeImageFile(Request $request, array &$data): ?string
    {
        $data['image_url'] = $data['source_type'] === 'url' ? ($data['image_url'] ?? null) : null;

        if ($data['source_type'] !== 'upload' || ! $request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->storePublicly(
            'web-gallery/'.$request->attributes->get('village')['slug'],
            'public',
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The gallery image could not be stored.');
        }

        return $path;
    }

    private function uniqueSlug(string $value, ?WebGalleryAlbum $album = null): string
    {
        $baseSlug = Str::slug($value);
        if ($baseSlug === '') {
            $baseSlug = 'album';
        }

        $slug = $baseSlug;
        $suffix = 2;
        while (WebGalleryAlbum::query()
            ->where('slug', $slug)
            ->when($album, fn ($query) => $query->where('id', '!=', $album->id))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }

    private function imagesRedirect(Request $request, WebGalleryAlbum $album, string $message): RedirectResponse
    {
        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/galeri/'.$album->id.'/foto')
            ->with('status', $message);
    }

    private function deleteStoredImage(string $path, string $slug, VillageImageOptimizer $optimizer): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException("The gallery image [{$path}] could not be deleted.");
        }

        $optimizer->forgetBackup($slug, $path);
    }
}
