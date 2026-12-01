<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VillageApplicationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VillageApplicationSettingController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.application-settings.edit', [
            'adminPath' => $request->attributes->get('admin_path'),
            'setting' => $this->setting(),
            'village' => $request->attributes->get('village'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'public_site_enabled' => ['required', 'boolean'],
            'maintenance_message' => ['required_if:public_site_enabled,0', 'nullable', 'string', 'max:1000'],
        ]);

        $setting = $this->setting();
        $setting->update($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/aplikasi')
            ->with('status', 'Pengaturan aplikasi berhasil disimpan.');
    }

    private function setting(): VillageApplicationSetting
    {
        return VillageApplicationSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'public_site_enabled' => true,
                'maintenance_message' => 'Website desa sedang dalam pemeliharaan. Silakan kembali beberapa saat lagi.',
            ],
        );
    }
}
