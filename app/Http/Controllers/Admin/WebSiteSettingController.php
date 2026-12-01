<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebSiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WebSiteSettingController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.web.settings.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'setting' => WebSiteSetting::query()->findOrFail(1),
            'shortcuts' => config('public-superapp'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'articles_per_page' => ['required', 'integer', 'between:1,50'],
            'hero_mode' => ['nullable', Rule::in(['slider', 'static'])],
            'hero_enabled' => ['nullable', 'boolean'],
            'quick_visible_count' => ['nullable', 'integer', 'between:4,9'],
            'quick_shortcuts' => ['nullable', 'array', 'max:'.count(config('public-superapp'))],
            'quick_shortcuts.*' => ['string', Rule::in(array_keys(config('public-superapp')))],
            'hero_static_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $setting = WebSiteSetting::query()->findOrFail(1);

        if ($request->hasFile('hero_static_image')) {
            $oldPath = $setting->hero_static_image_path;
            $newPath = $request->file('hero_static_image')->storePublicly(
                'public-hero/'.$request->attributes->get('village')['slug'],
                'public',
            );

            if ($oldPath) {
                Storage::disk('public')->delete($oldPath);
            }

            $data['hero_static_image_path'] = $newPath;
        }

        unset($data['hero_static_image']);
        $data['hero_mode'] = $data['hero_mode'] ?? $setting->hero_mode;
        if ($request->exists('hero_enabled')) {
            $data['hero_enabled'] = $request->boolean('hero_enabled');
        }
        $data['quick_visible_count'] = min(9, max(4, (int) ($data['quick_visible_count'] ?? $setting->quick_visible_count ?? 9)));
        $data['quick_shortcuts'] = array_values(
            $request->exists('quick_shortcuts')
                ? ($data['quick_shortcuts'] ?? [])
                : ($setting->quick_shortcuts ?: array_keys(config('public-superapp')))
        );

        $setting->update($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/pengaturan')
            ->with('status', 'Pengaturan halaman web berhasil disimpan.');
    }
}
