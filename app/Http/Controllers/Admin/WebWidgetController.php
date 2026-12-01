<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebWidget;
use App\Services\VillageImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class WebWidgetController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', '');
        if (! in_array($status, ['', '0', '1'], true)) {
            abort(404);
        }

        return view('admin.web.widgets.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'status' => $status,
            'widgets' => WebWidget::query()
                ->when($status !== '', fn ($query) => $query->where('is_active', $status === '1'))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new WebWidget(['is_active' => true]), false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $imagePath = $this->storeImage($request);
        unset($data['image']);

        try {
            WebWidget::create([
                ...$data,
                'widget_key' => null,
                'widget_type' => WebWidget::TYPE_CUSTOM,
                'image_path' => $imagePath,
                'is_active' => $request->boolean('is_active'),
                'settings' => null,
            ]);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return $this->redirectToIndex($request, 'Widget khusus berhasil ditambahkan.');
    }

    public function edit(Request $request, WebWidget $widget): View
    {
        abort_unless($widget->widget_type === WebWidget::TYPE_CUSTOM, 404);

        return $this->form($request, $widget, true);
    }

    public function update(Request $request, WebWidget $widget, VillageImageOptimizer $optimizer): RedirectResponse
    {
        abort_unless($widget->widget_type === WebWidget::TYPE_CUSTOM, 404);

        $data = $this->validatedData($request, $widget);
        $newImagePath = $this->storeImage($request);
        $oldImagePath = $widget->image_path;
        $removeImage = $request->boolean('remove_image');
        unset($data['image'], $data['remove_image']);
        $data['image_path'] = $newImagePath ?? ($removeImage ? null : $oldImagePath);
        $data['is_active'] = $request->boolean('is_active');

        try {
            $widget->update($data);
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($oldImagePath !== null && ($newImagePath !== null || $removeImage)) {
            $this->deleteStoredImage($oldImagePath, $request->attributes->get('village')['slug'], $optimizer);
        }

        return $this->redirectToIndex($request, 'Widget khusus berhasil diperbarui.');
    }

    public function destroy(Request $request, WebWidget $widget, VillageImageOptimizer $optimizer): RedirectResponse
    {
        abort_unless($widget->widget_type === WebWidget::TYPE_CUSTOM, 404);
        $imagePath = $widget->image_path;
        $widget->delete();

        if ($imagePath !== null) {
            $this->deleteStoredImage($imagePath, $request->attributes->get('village')['slug'], $optimizer);
        }

        return $this->redirectToIndex($request, 'Widget khusus berhasil dihapus.');
    }

    public function updateStatus(Request $request, WebWidget $widget): RedirectResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        if ($data['is_active'] && ! $widget->supportsPublicRendering()) {
            return redirect()
                ->to($request->attributes->get('admin_path').'/admin-web/widget')
                ->withErrors(['is_active' => 'Widget ini menunggu modul terkait sebelum dapat ditampilkan.']);
        }

        $widget->update(['is_active' => $data['is_active']]);

        return $this->redirectToIndex($request, 'Status widget berhasil diperbarui.');
    }

    public function updateOrder(Request $request, WebWidget $widget): RedirectResponse
    {
        $data = $request->validate(['sort_order' => ['required', 'integer', 'between:0,1000000']]);
        $widget->update(['sort_order' => $data['sort_order']]);

        return $this->redirectToIndex($request, 'Urutan widget berhasil diperbarui.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'widget_ids' => ['required', 'array', 'min:1', 'max:500'],
            'widget_ids.*' => ['required', 'integer', 'distinct', 'exists:web_widgets,id'],
        ]);
        $widgetIds = array_map('intval', $data['widget_ids']);
        $currentIds = WebWidget::query()->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $submittedIds = $widgetIds;
        sort($currentIds);
        sort($submittedIds);

        if ($submittedIds !== $currentIds) {
            return redirect()
                ->to($request->attributes->get('admin_path').'/admin-web/widget')
                ->withErrors(['widget_ids' => 'Daftar widget berubah. Muat ulang halaman sebelum mengurutkan kembali.']);
        }

        DB::transaction(function () use ($widgetIds): void {
            foreach ($widgetIds as $index => $widgetId) {
                WebWidget::query()->whereKey($widgetId)->update(['sort_order' => ($index + 1) * 10]);
            }
        });

        return $this->redirectToIndex($request, 'Urutan widget berhasil disimpan.');
    }

    public function settings(Request $request, WebWidget $widget): View
    {
        abort_unless($widget->widget_key === 'aparatur_desa', 404);

        return view('admin.web.widgets.settings', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'widget' => $widget,
        ]);
    }

    public function updateSettings(Request $request, WebWidget $widget): RedirectResponse
    {
        abort_unless($widget->widget_key === 'aparatur_desa', 404);
        $data = $request->validate([
            'show_overlay' => ['nullable', 'boolean'],
            'autoplay' => ['nullable', 'boolean'],
            'interval_seconds' => ['nullable', 'integer', 'between:3,30'],
        ]);
        $widget->update([
            'settings' => [
                ...($widget->settings ?? []),
                'show_overlay' => (bool) ($data['show_overlay'] ?? false),
                'autoplay' => array_key_exists('autoplay', $data)
                    ? $request->boolean('autoplay')
                    : ($widget->settings['autoplay'] ?? true),
                'interval_seconds' => (int) ($data['interval_seconds'] ?? $widget->settings['interval_seconds'] ?? 5),
            ],
        ]);

        return $this->redirectToIndex($request, 'Pengaturan widget aparatur berhasil disimpan.');
    }

    private function form(Request $request, WebWidget $widget, bool $editing): View
    {
        return view('admin.web.widgets.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'widget' => $widget,
            'editing' => $editing,
        ]);
    }

    /**
     * @return array{title: string, content: string|null, sort_order: int, image: UploadedFile|null, remove_image: bool|string|null, is_active: bool|string|null}
     */
    private function validatedData(Request $request, ?WebWidget $widget = null): array
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:100'],
            'content' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif', 'max:1024'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request, $widget): void {
            $hasExistingImage = $widget?->image_path !== null && ! $request->boolean('remove_image');
            if (filled($request->input('content')) || $request->hasFile('image') || $hasExistingImage) {
                return;
            }

            $validator->errors()->add('content', 'Isi teks atau unggah gambar untuk widget khusus.');
        });

        return $validator->validate();
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->storePublicly(
            'web-widgets/'.$request->attributes->get('village')['slug'],
            'public',
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The widget image could not be stored.');
        }

        return $path;
    }

    private function deleteStoredImage(string $path, string $slug, VillageImageOptimizer $optimizer): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException("The widget image [{$path}] could not be deleted.");
        }

        $optimizer->forgetBackup($slug, $path);
    }

    private function redirectToIndex(Request $request, string $message): RedirectResponse
    {
        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/widget')
            ->with('status', $message);
    }
}
