<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\PopulationLog;
use App\Models\Region;
use App\Models\Resident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FamilyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $families = Family::query()
            ->with(['region.parent', 'head'])
            ->withCount('residents')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('kk_number', 'like', '%'.$search.'%')
                        ->orWhere('address', 'like', '%'.$search.'%')
                        ->orWhereHas('residents', function ($query) use ($search): void {
                            $query->where('name', 'like', '%'.$search.'%')
                                ->orWhere('nik', 'like', '%'.$search.'%');
                        });
                });
            })
            ->orderBy('kk_number')
            ->paginate(20)
            ->withQueryString();

        return view('admin.families.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'families' => $families,
            'search' => $search,
        ]);
    }

    public function show(Request $request, Family $family, ?string $errorMessage = null, ?string $residentSearchOverride = null): View
    {
        $family->load(['region.parent.parent', 'head']);
        $residentSearch = trim($residentSearchOverride ?? (string) $request->query('resident_search', ''));
        $canSearchResidents = mb_strlen($residentSearch) >= 2;
        $members = $family->residents()
            ->orderByRaw("CASE family_relationship WHEN 'kepala_keluarga' THEN 0 WHEN 'suami' THEN 1 WHEN 'istri' THEN 2 WHEN 'anak' THEN 3 WHEN 'orang_tua' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();
        $availableResidents = Resident::query()
            ->whereNull('family_id')
            ->where(fn ($query) => $query->whereNull('kk_number')->orWhere('kk_number', ''))
            ->when(
                $canSearchResidents,
                fn ($query) => $query->where(function ($query) use ($residentSearch): void {
                    $query->where('name', 'like', '%'.$residentSearch.'%')
                        ->orWhere('nik', 'like', '%'.$residentSearch.'%');
                }),
                fn ($query) => $query->whereRaw('1 = 0'),
            )
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.families.show', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'family' => $family,
            'members' => $members,
            'errorMessage' => $errorMessage,
            'residentSearch' => $residentSearch,
            'canSearchResidents' => $canSearchResidents,
            'availableResidents' => $availableResidents,
            'hasHead' => $family->residents()->where('family_relationship', 'kepala_keluarga')->exists(),
        ]);
    }

    public function attachResident(Request $request, Family $family): RedirectResponse|Response
    {
        $data = $request->validate([
            'resident_id' => ['required', 'integer', Rule::exists('residents', 'id')],
            'family_relationship' => [
                'required',
                Rule::in(['kepala_keluarga', 'suami', 'istri', 'anak', 'orang_tua', 'lainnya']),
            ],
        ]);

        $performedBy = $request->user()?->email;

        $errors = DB::transaction(function () use ($data, $family, $performedBy): ?array {
            $family = Family::query()->lockForUpdate()->findOrFail($family->id);
            $resident = Resident::query()->lockForUpdate()->findOrFail($data['resident_id']);

            if ($resident->family_id !== null || trim((string) $resident->kk_number) !== '') {
                return [
                    'resident_id' => 'Penduduk ini sudah terhubung ke keluarga atau memiliki nomor KK.',
                ];
            }

            if (
                $data['family_relationship'] === 'kepala_keluarga'
                && $family->residents()->where('family_relationship', 'kepala_keluarga')->exists()
            ) {
                return [
                    'family_relationship' => 'Keluarga ini sudah memiliki kepala keluarga.',
                ];
            }

            $before = collect($resident->getAttributes())->only(['family_id', 'family_relationship', 'kk_number'])->all();
            $resident->update([
                'family_id' => $family->id,
                'family_relationship' => $data['family_relationship'],
                'kk_number' => $family->kk_number,
            ]);
            PopulationLog::query()->create([
                'resident_id' => $resident->id,
                'action' => 'update',
                'description' => 'Menautkan penduduk ke data keluarga.',
                'performed_by' => $performedBy,
                'changes' => [
                    'before' => $before,
                    'after' => collect($resident->getAttributes())->only(['family_id', 'family_relationship', 'kk_number'])->all(),
                ],
            ]);

            return null;
        });

        if ($errors !== null) {
            return response(
                $this->show($request, $family, reset($errors), (string) $request->input('resident_search', '')),
                422,
            );
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/keluarga/'.$family->id)
            ->with('status', 'Penduduk berhasil ditambahkan sebagai anggota keluarga.');
    }

    public function detachResident(Request $request, Family $family, Resident $resident): RedirectResponse
    {
        return DB::transaction(function () use ($request, $family, $resident): RedirectResponse {
            $family = Family::query()->lockForUpdate()->findOrFail($family->id);
            $resident = Resident::query()->lockForUpdate()->findOrFail($resident->id);

            abort_unless($resident->family_id === $family->id, 404);
            abort_if($resident->family_relationship === 'kepala_keluarga', 404);

            $before = collect($resident->getAttributes())->only(['family_id', 'family_relationship', 'kk_number'])->all();
            $changes = [
                'family_id' => null,
                'family_relationship' => null,
            ];

            if ($resident->kk_number === $family->kk_number) {
                $changes['kk_number'] = null;
            }

            $resident->update($changes);
            PopulationLog::query()->create([
                'resident_id' => $resident->id,
                'action' => 'update',
                'description' => 'Mengeluarkan penduduk dari data keluarga karena koreksi keanggotaan.',
                'performed_by' => $request->user()?->email,
                'changes' => [
                    'before' => $before,
                    'after' => collect($resident->getAttributes())->only(['family_id', 'family_relationship', 'kk_number'])->all(),
                ],
            ]);

            return redirect()
                ->to($request->attributes->get('admin_path').'/keluarga/'.$family->id)
                ->with('status', 'Tautan anggota keluarga dikoreksi. Biodata penduduk tetap tersimpan.');
        });
    }

    public function create(Request $request): View
    {
        $returnToFamily = null;

        if ($request->query('family_kk_number') !== null) {
            $data = $request->validate([
                'family_kk_number' => ['required', 'digits:16', Rule::exists('families', 'kk_number')],
            ]);
            $returnToFamily = Family::query()->where('kk_number', $data['family_kk_number'])->firstOrFail();
        }

        return $this->form($request, new Family, false, $returnToFamily);
    }

    public function store(Request $request): RedirectResponse
    {
        Family::create($this->validatedData($request));

        return redirect()
            ->to($request->attributes->get('admin_path').'/keluarga')
            ->with('status', 'Data keluarga berhasil ditambahkan.');
    }

    public function edit(Request $request, Family $family): View
    {
        return $this->form($request, $family, true);
    }

    public function update(Request $request, Family $family): RedirectResponse
    {
        $family->update($this->validatedData($request, $family));

        return redirect()
            ->to($request->attributes->get('admin_path').'/keluarga')
            ->with('status', 'Data keluarga berhasil diperbarui.');
    }

    public function destroy(Request $request, Family $family): RedirectResponse
    {
        if ($family->residents()->exists()) {
            throw ValidationException::withMessages([
                'family' => 'Keluarga tidak dapat dihapus selama masih memiliki anggota penduduk.',
            ]);
        }

        $family->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/keluarga')
            ->with('status', 'Data keluarga berhasil dihapus.');
    }

    private function form(Request $request, Family $family, bool $editing, ?Family $returnToFamily = null): View
    {
        return view('admin.families.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'family' => $family,
            'editing' => $editing,
            'returnToFamily' => $returnToFamily,
            'regions' => Region::query()->where('type', 'rt')->orderBy('name')->with('parent.parent')->get(),
        ]);
    }

    /**
     * @return array{kk_number: string, address: string|null, region_id: int|null}
     */
    private function validatedData(Request $request, ?Family $family = null): array
    {
        $uniqueNumber = Rule::unique('families', 'kk_number');

        if ($family !== null) {
            $uniqueNumber->ignore($family->getKey());
        }

        return $request->validate([
            'kk_number' => ['required', 'digits:16', $uniqueNumber],
            'address' => ['nullable', 'string', 'max:2000'],
            'region_id' => [
                'nullable',
                'integer',
                Rule::exists('regions', 'id')->where('type', 'rt'),
            ],
        ]);
    }
}
