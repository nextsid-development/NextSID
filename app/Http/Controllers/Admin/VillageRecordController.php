<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Models\VillageRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class VillageRecordController extends Controller
{
    private const TYPES = [
        'letter-classification' => 'Klasifikasi surat',
        'letter-setting' => 'Pengaturan surat',
        'letter-requirement' => 'Daftar persyaratan surat',
        'letter-request' => 'Permohonan surat',
        'public-information' => 'Informasi publik',
        'incoming-letter' => 'Surat masuk',
        'outgoing-letter' => 'Surat keluar',
        'inventory' => 'Inventaris',
        'legal-product' => 'Produk hukum',
        'stunting' => 'Stunting',
        'vaccine' => 'Vaksin',
        'health-data' => 'Pendataan kesehatan',
        'health-monitoring' => 'Pemantauan kesehatan',
        'attendance-workday' => 'Jam kerja',
        'attendance-holiday' => 'Hari libur',
        'attendance-summary' => 'Rekapitulasi kehadiran',
        'attendance-complaint' => 'Pengaduan kehadiran',
        'attendance-reason' => 'Alasan keluar',
        'administration-general' => 'Administrasi umum',
        'administration-population' => 'Administrasi penduduk',
        'administration-development' => 'Administrasi pembangunan',
        'administration-archive' => 'Arsip desa',
        'administration-expedition' => 'Buku ekspedisi',
        'administration-leaflet' => 'Buku lembaran dan berita desa',
        'land-cash' => 'Buku tanah kas desa',
        'land-village' => 'Buku tanah di desa',
        'administration-assets' => 'Buku inventaris dan kekayaan desa',
        'population-mutation' => 'Buku mutasi penduduk',
        'temporary-population' => 'Buku penduduk sementara',
        'identity-book' => 'Buku KTP dan KK',
        'development-plan' => 'Buku rencana kerja pembangunan',
        'development-activity' => 'Bumindes kegiatan pembangunan',
        'community-cadre' => 'Kader pemberdayaan masyarakat',
        'development-result' => 'Buku hasil pembangunan',
        'kiosk-list' => 'Daftar anjungan',
        'kiosk-menu' => 'Menu anjungan',
        'kiosk-setting' => 'Pengaturan anjungan',
        'guest-data' => 'Data tamu',
        'guest-satisfaction' => 'Data kepuasan',
        'guest-question' => 'Data pertanyaan',
        'guest-purpose' => 'Data keperluan',
        'finance-apbdes' => 'APBDes',
        'finance-import' => 'Impor keuangan',
        'finance-report' => 'Laporan keuangan',
        'finance-input' => 'Input data keuangan',
        'finance-manual-report' => 'Laporan manual keuangan',
        'finance-apbdes-report' => 'Laporan APBDes',
        'analysis-category' => 'Kategori analisis',
        'analysis-indicator' => 'Indikator analisis',
        'analysis-classification' => 'Klasifikasi analisis',
        'analysis-period' => 'Periode analisis',
        'analysis-response' => 'Respon analisis',
        'analysis-report' => 'Laporan analisis',
        'analysis-statistic' => 'Statistik jawaban',
        'analysis-master' => 'Master analisis',
        'assistance-program' => 'Program bantuan',
        'assistance-participant' => 'Peserta bantuan',
        'land-parcel' => 'Daftar persil',
        'land-cdesa' => 'C-Desa',
        'land-development' => 'Pembangunan pertanahan',
        'lapak-category' => 'Kategori lapak',
        'lapak-product' => 'Produk lapak',
        'lapak-seller' => 'Pelapak',
        'complaint' => 'Pengaduan',
        'dtks' => 'DTKS',
        'contact-message' => 'Kirim pesan',
        'contact-list' => 'Daftar kontak',
        'contact-group' => 'Grup kontak',
    ];

    public function index(Request $request, string $type): View
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        $query = VillageRecord::query()
            ->where('record_type', $type)
            ->orderByDesc('record_date')
            ->orderBy('sort_order')
            ->orderByDesc('id');

        if ($type === 'lapak-product') {
            return view('admin.records.lapak-index', [
                'village' => $request->attributes->get('village'),
                'adminPath' => $request->attributes->get('admin_path'),
                'records' => $query->with('resident.serviceAccount')->paginate(20)->withQueryString(),
            ]);
        }

        if ($type === 'development-activity') {
            return view('admin.records.development-index', [
                'village' => $request->attributes->get('village'),
                'adminPath' => $request->attributes->get('admin_path'),
                'records' => $query->paginate(20)->withQueryString(),
            ]);
        }

        if ($type === 'finance-apbdes') {
            $records = $query->get()->sort(function (VillageRecord $left, VillageRecord $right): int {
                $yearOrder = (int) data_get($right->metadata, 'year') <=> (int) data_get($left->metadata, 'year');
                if ($yearOrder !== 0) {
                    return $yearOrder;
                }

                $categoryOrder = ['Pendapatan' => 0, 'Belanja' => 1, 'Pembiayaan' => 2];

                return ($categoryOrder[data_get($left->metadata, 'category')] ?? 99)
                    <=> ($categoryOrder[data_get($right->metadata, 'category')] ?? 99);
            })->values();

            return view('admin.records.finance-index', [
                'village' => $request->attributes->get('village'),
                'adminPath' => $request->attributes->get('admin_path'),
                'records' => $records,
                'years' => $records
                    ->map(fn (VillageRecord $record): int => (int) data_get($record->metadata, 'year'))
                    ->filter(fn (int $year): bool => $year > 0)
                    ->unique()
                    ->sortDesc()
                    ->values(),
            ]);
        }

        return view('admin.records.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'type' => $type,
            'title' => self::TYPES[$type],
            'records' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function createLapakProduct(Request $request): View
    {
        $product = new VillageRecord(['is_active' => true, 'metadata' => []]);

        return view('admin.records.lapak-form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'product' => $product,
            'selectedResident' => $this->selectedResident($request, $product),
            'editing' => false,
        ]);
    }

    public function createDevelopment(Request $request): View
    {
        return view('admin.records.development-form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'record' => new VillageRecord([
                'is_active' => true,
                'metadata' => [
                    'tahun_anggaran' => now()->year,
                    'sifat_proyek' => 'BARU',
                    'satuan_waktu' => 1,
                ],
            ]),
            'editing' => false,
        ]);
    }

    public function editDevelopment(Request $request, VillageRecord $record): View
    {
        abort_unless($record->record_type === 'development-activity', 404);

        return view('admin.records.development-form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'record' => $record,
            'editing' => true,
        ]);
    }

    public function editLapakProduct(Request $request, VillageRecord $record): View
    {
        abort_unless($record->record_type === 'lapak-product', 404);

        return view('admin.records.lapak-form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'product' => $record,
            'selectedResident' => $this->selectedResident($request, $record),
            'editing' => true,
        ]);
    }

    public function searchLapakResidents(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $term = trim($data['q']);

        $residents = Resident::query()
            ->where('status', 'active')
            ->where('name', 'like', '%'.$term.'%')
            ->with('serviceAccount:id,resident_id,status')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'dusun'])
            ->map(fn (Resident $resident): array => [
                'id' => $resident->id,
                'name' => $resident->name,
                'dusun' => $resident->dusun,
                'has_service_account' => $resident->serviceAccount !== null,
            ]);

        return response()->json(['results' => $residents]);
    }

    public function createFinance(Request $request): View
    {
        return view('admin.records.finance-form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'record' => new VillageRecord([
                'is_active' => true,
                'metadata' => ['year' => now()->year, 'category' => 'Pendapatan', 'budget' => 0, 'realization' => 0],
            ]),
            'editing' => false,
        ]);
    }

    public function editFinance(Request $request, VillageRecord $record): View
    {
        abort_unless($record->record_type === 'finance-apbdes', 404);

        return view('admin.records.finance-form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'record' => $record,
            'editing' => true,
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        if ($type === 'lapak-product') {
            VillageRecord::query()->create($this->lapakProductData($request));

            return redirect()
                ->to($request->attributes->get('admin_path').'/lapak/produk')
                ->with('status', 'Produk lapak berhasil ditambahkan.');
        }

        if ($type === 'development-activity') {
            VillageRecord::query()->create($this->developmentData($request));

            return redirect()
                ->to($request->attributes->get('admin_path').'/bumindes-kegiatan-pembangunan')
                ->with('status', 'Data pembangunan desa berhasil ditambahkan.');
        }

        if ($type === 'finance-apbdes') {
            $data = $this->financeData($request);
            $existing = VillageRecord::query()
                ->where('record_type', $type)
                ->where('metadata->year', $data['metadata']['year'])
                ->where('metadata->category', $data['metadata']['category'])
                ->first();

            if ($existing) {
                $existing->update($data);
            } else {
                VillageRecord::query()->create($data);
            }

            return redirect()
                ->to($request->attributes->get('admin_path').'/apbdes')
                ->with('status', 'Data APBDes berhasil disimpan.');
        }

        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'record_date' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);

        $data['record_type'] = $type;
        $data['code'] = filled($data['code']) ? trim($data['code']) : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        VillageRecord::query()->create($data);

        return back()->with('status', self::TYPES[$type].' berhasil ditambahkan.');
    }

    public function update(Request $request, string $type, VillageRecord $record): RedirectResponse
    {
        abort_unless(isset(self::TYPES[$type]) && $record->record_type === $type, 404);

        if ($type === 'lapak-product') {
            $record->update($this->lapakProductData($request, $record));

            return redirect()
                ->to($request->attributes->get('admin_path').'/lapak/produk')
                ->with('status', 'Produk lapak berhasil diperbarui.');
        }

        if ($type === 'development-activity') {
            $oldMetadata = is_array($record->metadata) ? $record->metadata : [];
            $record->update($this->developmentData($request, $record));
            $this->deleteRemovedDevelopmentImages($request, $oldMetadata, $record->metadata ?? []);

            return redirect()
                ->to($request->attributes->get('admin_path').'/bumindes-kegiatan-pembangunan')
                ->with('status', 'Data pembangunan desa berhasil diperbarui.');
        }

        if ($type === 'finance-apbdes') {
            $data = $this->financeData($request);
            $duplicate = VillageRecord::query()
                ->where('record_type', $type)
                ->where('id', '<>', $record->getKey())
                ->where('metadata->year', $data['metadata']['year'])
                ->where('metadata->category', $data['metadata']['category'])
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'category' => 'Kategori dan tahun tersebut sudah memiliki data APBDes.',
                ]);
            }

            $record->update($data);

            return redirect()
                ->to($request->attributes->get('admin_path').'/apbdes')
                ->with('status', 'Data APBDes berhasil diperbarui.');
        }

        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'record_date' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);

        $data['code'] = filled($data['code']) ? trim($data['code']) : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $record->update($data);

        return back()->with('status', self::TYPES[$type].' berhasil diperbarui.');
    }

    public function destroy(string $type, VillageRecord $record): RedirectResponse
    {
        abort_unless(isset(self::TYPES[$type]) && $record->record_type === $type, 404);
        $metadata = is_array($record->metadata) ? $record->metadata : [];
        $record->delete();

        if ($type === 'development-activity') {
            $this->deleteRemovedDevelopmentImages(request(), $metadata, []);
        }

        return back()->with('status', self::TYPES[$type].' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function developmentData(Request $request, ?VillageRecord $record = null): array
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'tahun_anggaran' => ['required', 'integer', 'between:1900,2100'],
            'sumber_dana' => ['nullable', 'array', 'max:7'],
            'sumber_dana.*' => ['string', 'max:200'],
            'lokasi' => ['nullable', 'string', 'max:1000'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'volume' => ['nullable', 'string', 'max:100'],
            'anggaran' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'perubahan_anggaran' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'sumber_biaya_pemerintah' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'sumber_biaya_provinsi' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'sumber_biaya_kab_kota' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'sumber_biaya_swadaya' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'realisasi_anggaran' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'silpa' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'pelaksana_kegiatan' => ['nullable', 'string', 'max:255'],
            'manfaat' => ['nullable', 'string', 'max:5000'],
            'waktu' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'satuan_waktu' => ['required', 'integer', 'in:1,2,3,4'],
            'sifat_proyek' => ['required', 'string', 'in:BARU,LANJUTAN'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'hapus_foto' => ['nullable', 'boolean'],
            'new_documentations' => ['nullable', 'array', 'max:10'],
            'new_documentations.*.gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'new_documentations.*.persentase' => ['nullable', 'integer', 'between:0,100'],
            'new_documentations.*.keterangan' => ['nullable', 'string', 'max:500'],
            'remove_documentations' => ['nullable', 'array'],
            'remove_documentations.*' => ['required', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);

        $oldMetadata = is_array($record?->metadata) ? $record->metadata : [];
        $metadata = array_merge($oldMetadata, [
            'sumber_dana' => array_values($data['sumber_dana'] ?? []),
            'lokasi' => filled($data['lokasi'] ?? null) ? trim($data['lokasi']) : null,
            'lat' => filled($data['lat'] ?? null) ? (float) $data['lat'] : null,
            'lng' => filled($data['lng'] ?? null) ? (float) $data['lng'] : null,
            'volume' => filled($data['volume'] ?? null) ? trim($data['volume']) : null,
            'tahun_anggaran' => (int) $data['tahun_anggaran'],
            'pelaksana_kegiatan' => filled($data['pelaksana_kegiatan'] ?? null) ? trim($data['pelaksana_kegiatan']) : null,
            'anggaran' => (int) ($data['anggaran'] ?? 0),
            'perubahan_anggaran' => (int) ($data['perubahan_anggaran'] ?? 0),
            'sumber_biaya_pemerintah' => (int) ($data['sumber_biaya_pemerintah'] ?? 0),
            'sumber_biaya_provinsi' => (int) ($data['sumber_biaya_provinsi'] ?? 0),
            'sumber_biaya_kab_kota' => (int) ($data['sumber_biaya_kab_kota'] ?? 0),
            'sumber_biaya_swadaya' => (int) ($data['sumber_biaya_swadaya'] ?? 0),
            'sumber_biaya_jumlah' => (int) ($data['sumber_biaya_pemerintah'] ?? 0)
                + (int) ($data['sumber_biaya_provinsi'] ?? 0)
                + (int) ($data['sumber_biaya_kab_kota'] ?? 0)
                + (int) ($data['sumber_biaya_swadaya'] ?? 0),
            'realisasi_anggaran' => (int) ($data['realisasi_anggaran'] ?? 0),
            'silpa' => (int) ($data['silpa'] ?? 0),
            'manfaat' => filled($data['manfaat'] ?? null) ? trim($data['manfaat']) : null,
            'waktu' => (int) ($data['waktu'] ?? 0),
            'satuan_waktu' => (int) $data['satuan_waktu'],
            'sifat_proyek' => $data['sifat_proyek'],
        ]);

        $villageSlug = (string) data_get($request->attributes->get('village'), 'slug');
        $directory = 'village-development/'.$villageSlug;
        if ($request->hasFile('foto')) {
            $metadata['foto'] = $this->storeDevelopmentImage($request->file('foto'), $directory);
        } elseif ($request->boolean('hapus_foto')) {
            unset($metadata['foto']);
        }

        $documentations = array_values($metadata['dokumentasi'] ?? []);
        foreach (array_unique($data['remove_documentations'] ?? []) as $index) {
            unset($documentations[(int) $index]);
        }

        foreach ($data['new_documentations'] ?? [] as $documentation) {
            $image = $documentation['gambar'] ?? null;
            if (! $image instanceof UploadedFile) {
                continue;
            }

            $documentations[] = [
                'gambar' => $this->storeDevelopmentImage($image, $directory),
                'persentase' => isset($documentation['persentase']) ? (int) $documentation['persentase'] : null,
                'keterangan' => filled($documentation['keterangan'] ?? null) ? trim($documentation['keterangan']) : null,
            ];
        }
        $metadata['dokumentasi'] = array_values($documentations);

        return [
            'record_type' => 'development-activity',
            'code' => filled($data['code'] ?? null) ? trim($data['code']) : null,
            'title' => trim($data['title']),
            'description' => filled($data['keterangan'] ?? null) ? trim($data['keterangan']) : null,
            'metadata' => $metadata,
            'record_date' => $data['tahun_anggaran'].'-01-01',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function storeDevelopmentImage(UploadedFile $file, string $directory): string
    {
        $path = $file->storePublicly($directory, 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Foto pembangunan gagal disimpan.');
        }

        return $path;
    }

    /**
     * @param  array<string, mixed>  $oldMetadata
     * @param  array<string, mixed>  $newMetadata
     */
    private function deleteRemovedDevelopmentImages(Request $request, array $oldMetadata, array $newMetadata): void
    {
        $villageSlug = (string) data_get($request->attributes->get('village'), 'slug');
        $allowedPrefix = 'village-development/'.$villageSlug.'/';
        $newPaths = collect([
            data_get($newMetadata, 'foto'),
            ...collect(data_get($newMetadata, 'dokumentasi', []))
                ->pluck('gambar')
                ->all(),
        ])->filter(fn ($path): bool => is_string($path))->all();
        $oldPaths = collect([
            data_get($oldMetadata, 'foto'),
            ...collect(data_get($oldMetadata, 'dokumentasi', []))
                ->pluck('gambar')
                ->all(),
        ])->filter(fn ($path): bool => is_string($path))
            ->unique()
            ->reject(fn (string $path): bool => in_array($path, $newPaths, true))
            ->filter(fn (string $path): bool => str_starts_with($path, $allowedPrefix));

        $disk = Storage::disk('public');
        foreach ($oldPaths as $path) {
            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('Foto pembangunan lama gagal dihapus.');
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function financeData(Request $request): array
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'category' => ['required', 'string', 'in:Pendapatan,Belanja,Pembiayaan'],
            'budget' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'realization' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $categoryOrder = ['Pendapatan' => 0, 'Belanja' => 1, 'Pembiayaan' => 2];
        $year = (int) $data['year'];
        $category = $data['category'];

        return [
            'record_type' => 'finance-apbdes',
            'code' => 'apbdes-'.$year.'-'.strtolower($category),
            'title' => $category,
            'description' => $data['description'] ?? null,
            'metadata' => [
                'year' => $year,
                'category' => $category,
                'budget' => (int) $data['budget'],
                'realization' => (int) $data['realization'],
            ],
            'record_date' => $year.'-12-31',
            'sort_order' => $categoryOrder[$category],
            'is_active' => (bool) $data['is_active'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lapakProductData(Request $request, ?VillageRecord $record = null): array
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'resident_id' => ['nullable', 'integer', 'exists:residents,id'],
            'category' => ['nullable', 'string', 'max:100'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'unit' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\\- ]*$/'],
            'image_path' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'map_public' => ['nullable', 'boolean'],
            'publish_seller_name' => ['nullable', 'boolean'],
            'record_date' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (
            $request->boolean('map_public')
            && ! $request->filled('location')
            && (! $request->filled('latitude') || ! $request->filled('longitude'))
        ) {
            throw ValidationException::withMessages([
                'map_public' => 'Isi area atau koordinat publik sebelum menampilkan lokasi pada peta.',
            ]);
        }

        $lapakMetadataKeys = [
            'category', 'price', 'unit', 'whatsapp', 'image_path',
            'location', 'latitude', 'longitude', 'map_public', 'publish_seller_name',
        ];
        $metadata = array_merge(array_diff_key(
            is_array($record?->metadata) ? $record->metadata : [],
            array_flip($lapakMetadataKeys),
        ), array_filter([
            'category' => filled($data['category'] ?? null) ? trim($data['category']) : null,
            'price' => filled($data['price'] ?? null) ? (float) $data['price'] : null,
            'unit' => filled($data['unit'] ?? null) ? trim($data['unit']) : null,
            'whatsapp' => filled($data['whatsapp'] ?? null) ? trim($data['whatsapp']) : null,
            'image_path' => filled($data['image_path'] ?? null) ? trim($data['image_path']) : null,
            'location' => filled($data['location'] ?? null) ? trim($data['location']) : null,
            'latitude' => filled($data['latitude'] ?? null) ? (float) $data['latitude'] : null,
            'longitude' => filled($data['longitude'] ?? null) ? (float) $data['longitude'] : null,
            'map_public' => $request->boolean('map_public'),
            'publish_seller_name' => $request->boolean('publish_seller_name'),
        ], fn ($value): bool => $value !== null && $value !== ''));

        return [
            'record_type' => 'lapak-product',
            'resident_id' => $data['resident_id'] ?? null,
            'code' => filled($data['code'] ?? null) ? trim($data['code']) : null,
            'title' => $data['title'],
            'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
            'metadata' => $metadata,
            'record_date' => $data['record_date'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function selectedResident(Request $request, VillageRecord $product): ?Resident
    {
        $residentId = old('resident_id', $product->resident_id);
        if (! $residentId) {
            return null;
        }

        return Resident::query()
            ->with('serviceAccount:id,resident_id,status')
            ->find($residentId, ['id', 'name', 'dusun']);
    }
}
