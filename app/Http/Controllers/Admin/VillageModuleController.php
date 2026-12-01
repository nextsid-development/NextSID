<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VillageModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VillageModuleController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.modules.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'modules' => VillageModule::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, VillageModule $module): RedirectResponse
    {
        if (! $module->is_available) {
            throw ValidationException::withMessages([
                'module' => 'Modul ini belum tersedia di NextSID dan tidak dapat diaktifkan.',
            ]);
        }

        $data = $request->validate([
            'is_enabled' => ['required', 'boolean'],
        ]);

        $module->update(['is_enabled' => (bool) $data['is_enabled']]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/modul')
            ->with('status', 'Status modul '.$module->name.' berhasil diperbarui.');
    }
}
