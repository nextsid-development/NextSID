<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\PopulationLog;
use App\Models\Region;
use App\Models\Resident;
use App\Models\VillageOfficial;
use App\Services\OpenSidResidentSpreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResidentController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'official_id' => ['nullable', 'integer', Rule::exists('village_officials', 'id')],
        ]);
        $term = trim($data['q'] ?? '');

        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $linkedResidentIds = VillageOfficial::query()
            ->whereNotNull('resident_id')
            ->when(
                isset($data['official_id']),
                fn ($query) => $query->where('id', '<>', $data['official_id']),
            )
            ->pluck('resident_id');

        $residents = $this->applyDusunScope(Resident::query(), $request)
            ->whereNotIn('id', $linkedResidentIds)
            ->where(function ($query) use ($term): void {
                $query->where('nik', 'like', '%'.$term.'%')
                    ->orWhere('name', 'like', '%'.$term.'%');
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'nik', 'name'])
            ->map(fn (Resident $resident): array => [
                'id' => $resident->id,
                'nik' => $resident->nik,
                'name' => $resident->name,
            ]);

        return response()->json(['results' => $residents]);
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $residents = $this->applyDusunScope(Resident::query(), $request)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nik', 'like', '%'.$search.'%')
                        ->orWhere('kk_number', 'like', '%'.$search.'%')
                        ->orWhereHas('family', function ($query) use ($search): void {
                            $query->where('kk_number', 'like', '%'.$search.'%');
                        });
                });
            })
            ->with('family')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.residents.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'residents' => $residents,
            'search' => $search,
        ]);
    }

    public function importForm(Request $request): View
    {
        return view('admin.residents.import', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
        ]);
    }

    public function import(Request $request, OpenSidResidentSpreadsheet $spreadsheet): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xlsm', 'max:51200'],
        ], [
            'file.required' => 'Pilih berkas Excel OpenSID terlebih dahulu.',
            'file.mimes' => 'Berkas harus berformat XLSX atau XLSM.',
            'file.max' => 'Ukuran berkas tidak boleh lebih dari 50 MB.',
        ]);
        $imported = $spreadsheet->import($validated['file']);

        return redirect()
            ->to($request->attributes->get('admin_path').'/penduduk')
            ->with('status', "{$imported} data penduduk berhasil diimpor dari Excel.");
    }

    public function export(Request $request, OpenSidResidentSpreadsheet $spreadsheet): BinaryFileResponse
    {
        $path = tempnam(storage_path('app'), 'nextsid-residents-');

        if ($path === false) {
            throw new RuntimeException('Berkas sementara untuk ekspor penduduk tidak dapat dibuat.');
        }

        $ready = false;

        try {
            $spreadsheet->writeExport($path);
            $ready = true;
        } finally {
            if (! $ready && File::exists($path)) {
                File::delete($path);
            }
        }

        return response()
            ->download($path, 'penduduk.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function create(Request $request): View
    {
        $returnToFamily = null;

        if ($request->query('family_kk_number') !== null) {
            abort_if($request->user()?->isDusunHeadAccount(), 403);
            $data = $request->validate([
                'family_kk_number' => ['required', 'digits:16', Rule::exists('families', 'kk_number')],
            ]);
            $returnToFamily = Family::query()->where('kk_number', $data['family_kk_number'])->firstOrFail();
        }

        return view('admin.residents.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'resident' => new Resident,
            'editing' => false,
            'regions' => $this->residentRegions($request),
            'selectedRegionId' => null,
            'returnToFamily' => $returnToFamily,
            'isDusunHead' => $request->user()?->isDusunHeadAccount() ?? false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $resident = Resident::create($this->validatedData($request));
        PopulationLog::query()->create([
            'resident_id' => $resident->id,
            'action' => 'create',
            'description' => 'Menambahkan data penduduk.',
            'performed_by' => $request->user()?->email,
            'changes' => ['name' => $resident->name, 'nik' => $resident->nik],
        ]);

        if ($request->integer('return_to_family') === $resident->family_id && $resident->family_id !== null) {
            return redirect()
                ->to($request->attributes->get('admin_path').'/keluarga/'.$resident->family_id)
                ->with('status', 'Anggota keluarga berhasil ditambahkan.');
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/penduduk')
            ->with('status', 'Data penduduk berhasil ditambahkan.');
    }

    public function edit(Request $request, Resident $resident): View
    {
        $this->ensureResidentInDusun($request, $resident);

        return view('admin.residents.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'resident' => $resident,
            'editing' => true,
            'regions' => $this->residentRegions($request),
            'selectedRegionId' => $this->selectedRegionId($resident),
            'returnToFamily' => null,
            'isDusunHead' => $request->user()?->isDusunHeadAccount() ?? false,
        ]);
    }

    public function update(Request $request, Resident $resident): RedirectResponse
    {
        $this->ensureResidentInDusun($request, $resident);
        $before = $resident->getAttributes();
        $resident->update($this->validatedData($request, $resident));
        PopulationLog::query()->create([
            'resident_id' => $resident->id,
            'action' => 'update',
            'description' => 'Memperbarui data penduduk.',
            'performed_by' => $request->user()?->email,
            'changes' => [
                'before' => collect($before)->only(['name', 'nik', 'birth_date', 'gender', 'status'])->all(),
                'after' => collect($resident->getAttributes())->only(['name', 'nik', 'birth_date', 'gender', 'status'])->all(),
            ],
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/penduduk')
            ->with('status', 'Data penduduk berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Resident $resident = null): array
    {
        $uniqueNik = Rule::unique('residents', 'nik');

        if ($resident !== null) {
            $uniqueNik->ignore($resident->getKey());
        }

        $data = $request->validate([
            'nik' => ['required', 'digits:16', $uniqueNik],
            'kk_number' => ['nullable', 'digits:16'],
            'family_kk_number' => ['nullable', 'digits:16', Rule::exists('families', 'kk_number')],
            'family_relationship' => [
                'nullable',
                'required_with:family_kk_number',
                Rule::in(['kepala_keluarga', 'suami', 'istri', 'anak', 'orang_tua', 'lainnya']),
            ],
            'region_id' => [
                Rule::requiredIf($request->user()?->isDusunHeadAccount()),
                'nullable',
                'integer',
                Rule::exists('regions', 'id')->where('type', 'rt'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:2000'],
            'dusun' => ['nullable', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:3'],
            'rw' => ['nullable', 'string', 'max:3'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($request->user()?->isDusunHeadAccount()) {
            $this->ensureRegionInDusun($request, $data['region_id'] ?? null);
        }

        if (! empty($data['family_kk_number'])) {
            $family = Family::query()->where('kk_number', $data['family_kk_number'])->firstOrFail();
            if ($request->user()?->isDusunHeadAccount() && ! $this->familyBelongsToDusun($family, $request)) {
                throw ValidationException::withMessages([
                    'family_kk_number' => 'Akun Kepala Dusun hanya dapat menautkan keluarga di dusun tugasnya.',
                ]);
            }
            $isDuplicateHead = $data['family_relationship'] === 'kepala_keluarga'
                && $family->residents()
                    ->where('family_relationship', 'kepala_keluarga')
                    ->when($resident !== null, fn ($query) => $query->where('id', '<>', $resident->getKey()))
                    ->exists();

            if ($isDuplicateHead) {
                throw ValidationException::withMessages([
                    'family_relationship' => 'Data keluarga ini sudah memiliki kepala keluarga.',
                ]);
            }

            $data['family_id'] = $family->getKey();
            $data['kk_number'] = $family->kk_number;
            if (! array_key_exists('region_id', $data) && $family->region_id !== null) {
                $data['region_id'] = $family->region_id;
            }
        } else {
            $data['family_id'] = null;
            $data['family_relationship'] = null;
        }

        if (! empty($data['region_id'])) {
            $region = Region::query()->with('parent.parent')->findOrFail($data['region_id']);
            $data['dusun'] = $region->parent?->parent?->name;
            $data['rw'] = $region->parent?->name;
            $data['rt'] = $region->name;
        }

        unset($data['family_kk_number']);

        return $data;
    }

    /**
     * @return Collection<int, Region>
     */
    private function residentRegions(Request $request): Collection
    {
        $query = Region::query()
            ->where('type', 'rt')
            ->with('parent.parent')
            ->orderBy('name');

        if ($request->user()?->isDusunHeadAccount()) {
            $dusun = $this->assignedDusun($request);
            $query->whereHas('parent.parent', fn ($query) => $query->whereKey($dusun->getKey()));
        }

        return $query->get();
    }

    private function selectedRegionId(Resident $resident): ?int
    {
        if ($resident->region_id !== null) {
            return $resident->region_id;
        }

        if (filled($resident->dusun) && filled($resident->rw) && filled($resident->rt)) {
            $regionId = Region::query()
                ->where('type', 'rt')
                ->where('name', $resident->rt)
                ->whereHas('parent', function ($query) use ($resident): void {
                    $query->where('type', 'rw')
                        ->where('name', $resident->rw)
                        ->whereHas('parent', fn ($query) => $query->where('type', 'dusun')->where('name', $resident->dusun));
                })
                ->value('id');

            if ($regionId !== null) {
                return (int) $regionId;
            }
        }

        return $resident->family?->region_id;
    }

    private function applyDusunScope(Builder $query, Request $request): Builder
    {
        if (! $request->user()?->isDusunHeadAccount()) {
            return $query;
        }

        $dusun = $this->assignedDusun($request);

        return $query->where(function ($query) use ($dusun): void {
            $query->whereHas('region.parent.parent', fn ($query) => $query->whereKey($dusun->getKey()))
                ->orWhere(fn ($query) => $query->whereNull('region_id')->where('dusun', $dusun->name));
        });
    }

    private function ensureResidentInDusun(Request $request, Resident $resident): void
    {
        abort_unless(
            $this->applyDusunScope(Resident::query()->whereKey($resident->getKey()), $request)->exists(),
            404,
        );
    }

    private function ensureRegionInDusun(Request $request, mixed $regionId): void
    {
        $dusun = $this->assignedDusun($request);
        $belongsToDusun = Region::query()
            ->whereKey($regionId)
            ->where('type', 'rt')
            ->whereHas('parent.parent', fn ($query) => $query->whereKey($dusun->getKey()))
            ->exists();

        if (! $belongsToDusun) {
            throw ValidationException::withMessages([
                'region_id' => 'Wilayah RT harus berada di dusun tugas akun ini.',
            ]);
        }
    }

    private function familyBelongsToDusun(Family $family, Request $request): bool
    {
        $dusun = $this->assignedDusun($request);

        return Family::query()
            ->whereKey($family->getKey())
            ->where(function ($query) use ($dusun): void {
                $query->whereHas('region.parent.parent', fn ($query) => $query->whereKey($dusun->getKey()))
                    ->orWhereHas('residents', function ($query) use ($dusun): void {
                        $query->whereHas('region.parent.parent', fn ($query) => $query->whereKey($dusun->getKey()))
                            ->orWhere(fn ($query) => $query->whereNull('region_id')->where('dusun', $dusun->name));
                    });
            })
            ->exists();
    }

    private function assignedDusun(Request $request): Region
    {
        $dusun = $request->user()?->dusunRegion;
        abort_unless($dusun !== null && $dusun->type === 'dusun', 403);

        return $dusun;
    }
}
