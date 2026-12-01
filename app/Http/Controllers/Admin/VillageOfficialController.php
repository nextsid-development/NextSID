<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Models\VillageOfficial;
use App\Models\WebWidget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class VillageOfficialController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $sliderWidget = WebWidget::query()->where('widget_key', 'aparatur_desa')->first();
        $sliderSettings = $sliderWidget?->settings ?? [];
        $officials = VillageOfficial::query()
            ->with('resident')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('position', 'like', '%'.$search.'%')
                        ->orWhere('nik', 'like', '%'.$search.'%')
                        ->orWhere('nip', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhereHas('resident', function ($query) use ($search): void {
                            $query->where('name', 'like', '%'.$search.'%')
                                ->orWhere('nik', 'like', '%'.$search.'%');
                        });
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.government.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'officials' => $officials,
            'search' => $search,
            'sliderSettings' => [
                'autoplay' => $sliderSettings['autoplay'] ?? true,
                'interval_seconds' => $sliderSettings['interval_seconds'] ?? 5,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new VillageOfficial(['is_active' => true]), false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $photoPath = $this->storePhoto($request);

        try {
            VillageOfficial::create([...$data, 'photo_path' => $photoPath]);
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/pemerintahan-desa')
            ->with('status', 'Data perangkat desa berhasil ditambahkan.');
    }

    public function edit(Request $request, VillageOfficial $official): View
    {
        $official->loadMissing('resident');

        return $this->form($request, $official, true);
    }

    public function update(Request $request, VillageOfficial $official): RedirectResponse
    {
        $data = $this->validatedData($request, $official);
        $newPhotoPath = $this->storePhoto($request);
        $oldPhotoPath = $official->photo_path;
        $removePhoto = $request->boolean('remove_photo');
        $data['photo_path'] = $newPhotoPath ?? ($removePhoto ? null : $oldPhotoPath);

        try {
            $official->update($data);
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($oldPhotoPath !== null && ($newPhotoPath !== null || $removePhoto)) {
            $this->deletePhoto($oldPhotoPath);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/pemerintahan-desa')
            ->with('status', 'Data perangkat desa berhasil diperbarui.');
    }

    public function destroy(Request $request, VillageOfficial $official): RedirectResponse
    {
        $photoPath = $official->photo_path;
        $official->delete();

        if ($photoPath !== null) {
            $this->deletePhoto($photoPath);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/pemerintahan-desa')
            ->with('status', 'Data perangkat desa berhasil dihapus.');
    }

    public function updateSliderSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'autoplay' => ['nullable', 'boolean'],
            'interval_seconds' => ['required', 'integer', 'between:3,30'],
        ]);
        $widget = WebWidget::query()->where('widget_key', 'aparatur_desa')->firstOrFail();
        $widget->update([
            'settings' => [
                ...($widget->settings ?? []),
                'autoplay' => $request->boolean('autoplay'),
                'interval_seconds' => (int) $data['interval_seconds'],
            ],
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/pemerintahan-desa')
            ->with('status', 'Pengaturan slider aparatur berhasil disimpan.');
    }

    private function form(Request $request, VillageOfficial $official, bool $editing): View
    {
        $residentId = old('resident_id', $official->resident_id);
        $selectedResident = $residentId
            ? Resident::query()->find($residentId)
            : null;
        $personSource = old('person_source', $editing
            ? ($official->resident_id ? 'resident' : 'external')
            : 'resident');

        return view('admin.government.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'official' => $official,
            'editing' => $editing,
            'personSource' => $personSource,
            'selectedResident' => $selectedResident,
        ]);
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $path = $request->file('photo')->storePublicly(
            'village-officials/'.$request->attributes->get('village')['slug'],
            'public',
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The village official photo could not be stored.');
        }

        return $path;
    }

    private function deletePhoto(string $path): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException("The village official photo [{$path}] could not be deleted.");
        }
    }

    /**
     * @return array{position: string, name: string, nik: string|null, resident_id: int|null, nip: string|null, phone: string|null, email: string|null, sort_order: int, is_active: bool|string|int}
     */
    private function validatedData(Request $request, ?VillageOfficial $official = null): array
    {
        $personSource = $request->input('person_source');
        $uniqueResident = Rule::unique('village_officials', 'resident_id');

        if ($official !== null) {
            $uniqueResident->ignore($official->id);
        }

        $data = $request->validate([
            'person_source' => ['required', Rule::in(['resident', 'external'])],
            'resident_id' => [
                Rule::requiredIf($personSource === 'resident'),
                'nullable',
                'integer',
                Rule::exists('residents', 'id'),
                $uniqueResident,
            ],
            'position' => ['required', 'string', 'max:100'],
            'name' => [Rule::requiredIf($personSource === 'external'), 'nullable', 'string', 'max:150'],
            'nik' => ['nullable', 'digits:16'],
            'nip' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_photo' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
            'is_active' => ['required', 'boolean'],
        ]);
        unset($data['photo'], $data['remove_photo']);

        if ($personSource === 'resident') {
            $resident = Resident::query()->findOrFail($data['resident_id']);

            return [
                ...$data,
                'name' => $resident->name,
                'nik' => $resident->nik,
                'resident_id' => $resident->id,
            ];
        }

        return [
            ...$data,
            'resident_id' => null,
            'nik' => $data['nik'] ?? null,
        ];
    }
}
