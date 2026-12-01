<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebGalleryAlbum;
use App\Models\WebSliderSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebSliderController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.web.slider.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'setting' => WebSliderSetting::query()->firstOrCreate(
                ['id' => 1],
                ['source' => 'latest', 'image_count' => 10],
            ),
            'albums' => WebGalleryAlbum::query()
                ->where('is_active', true)
                ->whereHas('activeImages')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', Rule::in(['latest', 'featured', 'gallery'])],
            'album_id' => ['nullable', 'integer', 'exists:web_gallery_albums,id'],
            'image_count' => ['required', 'integer', 'between:1,20'],
        ]);

        if ($data['source'] === 'gallery') {
            $album = WebGalleryAlbum::query()
                ->whereKey($data['album_id'] ?? null)
                ->where('is_active', true)
                ->whereHas('activeImages')
                ->first();

            if ($album === null) {
                throw ValidationException::withMessages([
                    'album_id' => 'Pilih album aktif yang memiliki foto aktif untuk sumber slider.',
                ]);
            }

            $data['album_id'] = $album->id;
        } else {
            $data['album_id'] = null;
        }

        $setting = WebSliderSetting::query()->firstOrCreate(
            ['id' => 1],
            ['source' => 'latest', 'image_count' => 10],
        );
        $setting->update($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/slider')
            ->with('status', 'Pengaturan slider berhasil disimpan.');
    }
}
