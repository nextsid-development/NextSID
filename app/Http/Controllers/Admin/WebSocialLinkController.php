<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebSocialLink;
use App\Services\VillageImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class WebSocialLinkController extends Controller
{
    private const PLATFORMS = ['Facebook', 'Instagram', 'YouTube', 'TikTok', 'X', 'WhatsApp', 'Telegram', 'Threads', 'LinkedIn', 'Lainnya'];

    public function index(Request $request): View
    {
        return view('admin.web.social.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'links' => WebSocialLink::query()->orderBy('sort_order')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new WebSocialLink(['is_active' => true]), false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $filePath = $request->file('icon')?->storePublicly(
            'web-social-links/'.$request->attributes->get('village')['slug'],
            'public',
        );

        if ($request->hasFile('icon') && (! is_string($filePath) || $filePath === '')) {
            throw new RuntimeException('The social media icon could not be stored.');
        }

        try {
            WebSocialLink::create([
                ...$data,
                'is_active' => $request->boolean('is_active'),
                'image_path' => $filePath,
            ]);
        } catch (Throwable $exception) {
            if ($filePath !== null) {
                Storage::disk('public')->delete($filePath);
            }

            throw $exception;
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/media-sosial')
            ->with('status', 'Media sosial berhasil ditambahkan.');
    }

    public function edit(Request $request, WebSocialLink $link): View
    {
        return $this->form($request, $link, true);
    }

    public function update(Request $request, WebSocialLink $link, VillageImageOptimizer $optimizer): RedirectResponse
    {
        $data = $this->validatedData($request);
        $oldPath = $link->image_path;
        $newPath = null;
        $removeImage = $request->boolean('remove_icon');

        if ($request->hasFile('icon')) {
            $newPath = $request->file('icon')->storePublicly(
                'web-social-links/'.$request->attributes->get('village')['slug'],
                'public',
            );

            if (! is_string($newPath) || $newPath === '') {
                throw new RuntimeException('The social media icon could not be stored.');
            }
        }

        try {
            $link->update([
                ...$data,
                'is_active' => $request->boolean('is_active'),
                'image_path' => $newPath ?? ($removeImage ? null : $oldPath),
            ]);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($oldPath !== null && ($newPath !== null || $removeImage)) {
            $this->deleteStoredIcon($oldPath, $request->attributes->get('village')['slug'], $optimizer);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/media-sosial')
            ->with('status', 'Media sosial berhasil diperbarui.');
    }

    public function destroy(Request $request, WebSocialLink $link, VillageImageOptimizer $optimizer): RedirectResponse
    {
        $link->delete();

        if ($link->image_path !== null) {
            $this->deleteStoredIcon($link->image_path, $request->attributes->get('village')['slug'], $optimizer);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/media-sosial')
            ->with('status', 'Media sosial berhasil dihapus.');
    }

    private function form(Request $request, WebSocialLink $link, bool $editing): View
    {
        return view('admin.web.social.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'link' => $link,
            'editing' => $editing,
            'platforms' => self::PLATFORMS,
        ]);
    }

    /**
     * @return array{name: string, platform: string, url: string, sort_order: int, icon: UploadedFile|null, remove_icon: bool|string|null}
     */
    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'platform' => ['required', Rule::in(self::PLATFORMS)],
            'url' => ['required', 'url:http,https', 'max:500'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'icon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_icon' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        unset($data['icon'], $data['remove_icon'], $data['is_active']);

        return $data;
    }

    private function deleteStoredIcon(string $path, string $slug, VillageImageOptimizer $optimizer): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException("The social media icon [{$path}] could not be deleted.");
        }

        $optimizer->forgetBackup($slug, $path);
    }
}
