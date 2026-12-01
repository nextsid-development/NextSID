<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VillageIdentity;
use App\Models\VillageStatusSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VillageStatusController extends Controller
{
    private const IDM_MIN_YEAR = 2021;

    private const SDGS_GOALS = [
        'Tanpa Kemiskinan',
        'Tanpa Kelaparan',
        'Kehidupan Sehat dan Sejahtera',
        'Pendidikan Berkualitas',
        'Kesetaraan Gender',
        'Air Bersih dan Sanitasi Layak',
        'Energi Bersih dan Terjangkau',
        'Pekerjaan Layak dan Pertumbuhan Ekonomi',
        'Industri, Inovasi, dan Infrastruktur',
        'Berkurangnya Kesenjangan',
        'Kota dan Permukiman Berkelanjutan',
        'Konsumsi dan Produksi Bertanggung Jawab',
        'Penanganan Perubahan Iklim',
        'Ekosistem Lautan',
        'Ekosistem Daratan',
        'Perdamaian, Keadilan, dan Kelembagaan Tangguh',
        'Kemitraan untuk Mencapai Tujuan',
    ];

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'idm');
        abort_unless(in_array($tab, ['idm', 'sdgs'], true), 404);

        $identity = VillageIdentity::query()->find(1);
        $settings = $this->settings();
        $data = $tab === 'idm'
            ? $this->loadIdm($identity, $settings->idm_year)
            : $this->loadSdgs($identity);

        return view('admin.village-status.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'identity' => $identity,
            'settings' => $settings,
            'tab' => $tab,
            'years' => $this->availableYears(),
            'data' => $data,
        ]);
    }

    public function saveIdmYear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', Rule::in($this->availableYears())],
        ]);
        $settings = $this->settings();
        $settings->idm_year = $data['year'];
        $settings->save();

        return redirect()
            ->to($request->attributes->get('admin_path').'/status-desa?tab=idm')
            ->with('status', 'Tahun IDM berhasil disimpan.');
    }

    public function refresh(Request $request, string $type): RedirectResponse
    {
        abort_unless(in_array($type, ['idm', 'sdgs'], true), 404);

        $identity = VillageIdentity::query()->find(1);
        $result = $type === 'idm'
            ? $this->loadIdm($identity, $this->settings()->idm_year, true)
            : $this->loadSdgs($identity, true);

        $redirect = redirect()->to($request->attributes->get('admin_path').'/status-desa?tab='.$type);

        return $result['error'] !== null
            ? $redirect->with('status_error', $result['error'])
            : $redirect->with('status', 'Data '.strtoupper($type).' berhasil diperbarui.');
    }

    /**
     * @return array{data: array<string, mixed>|null, error: string|null, updated_at: string|null}
     */
    private function loadIdm(?VillageIdentity $identity, int $year, bool $refresh = false): array
    {
        $code = trim((string) $identity?->village_code);
        if ($code === '') {
            return $this->failedResult(null, 'Kode desa belum diisi. Lengkapi Kode Desa pada menu Identitas Desa untuk melihat data IDM.');
        }

        $cacheKey = 'village-status:idm:'.$code.':'.$year;
        $cached = Cache::get($cacheKey);
        if (! $refresh && $this->isCachedResult($cached)) {
            return $cached;
        }

        $url = rtrim((string) config('services.village_status.idm_url'), '/').'/'.rawurlencode($code).'/'.$year;

        try {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->get($url);
        } catch (ConnectionException $exception) {
            Log::warning('IDM API connection failed.', ['message' => $exception->getMessage()]);

            return $this->failedResult($cached, 'Tidak dapat terhubung ke layanan IDM. Periksa koneksi internet atau coba perbarui kembali.');
        }

        if (! $response->successful()) {
            Log::warning('IDM API returned an unsuccessful response.', ['status' => $response->status()]);

            return $this->failedResult($cached, 'Data IDM belum dapat diambil dari layanan Kemendesa untuk kode desa dan tahun yang dipilih.');
        }

        $payload = $response->json();
        $mapData = is_array($payload) ? ($payload['mapData'] ?? null) : null;
        if (
            ! is_array($mapData)
            || ! is_array($mapData['SUMMARIES'] ?? null)
            || ! is_array($mapData['IDENTITAS'] ?? null)
            || ! is_array($mapData['ROW'] ?? null)
        ) {
            Log::warning('IDM API returned an unexpected response shape.');

            return $this->failedResult($cached, 'Format data IDM dari layanan Kemendesa tidak dikenali.');
        }

        $mapData['SUMMARIES'] = array_filter(
            $mapData['SUMMARIES'],
            fn ($value): bool => is_scalar($value) || $value === null,
        );
        $mapData['IDENTITAS'] = array_values(array_map(
            fn (array $item): array => array_filter($item, fn ($value): bool => is_scalar($value) || $value === null),
            array_filter($mapData['IDENTITAS'], 'is_array'),
        ));
        $mapData['ROW'] = array_values(array_map(
            fn (array $item): array => array_filter($item, fn ($value): bool => is_scalar($value) || $value === null),
            array_filter($mapData['ROW'], 'is_array'),
        ));

        $result = [
            'data' => $mapData,
            'error' => null,
            'updated_at' => now()->toIso8601String(),
        ];
        Cache::put($cacheKey, $result, now()->addYear());

        return $result;
    }

    /**
     * @return array{data: array<string, mixed>|null, error: string|null, updated_at: string|null}
     */
    private function loadSdgs(?VillageIdentity $identity, bool $refresh = false): array
    {
        $code = trim((string) $identity?->bps_code);
        if ($code === '') {
            return $this->failedResult(null, 'Kode BPS belum diisi. Lengkapi Kode BPS pada menu Identitas Desa untuk melihat data SDGs.');
        }

        $cacheKey = 'village-status:sdgs:'.$code;
        $cached = Cache::get($cacheKey);
        if (! $refresh && $this->isCachedResult($cached)) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->get((string) config('services.village_status.sdgs_url'), ['location_code' => $code]);
        } catch (ConnectionException $exception) {
            Log::warning('SDGs API connection failed.', ['message' => $exception->getMessage()]);

            return $this->failedResult($cached, 'Tidak dapat terhubung ke layanan SDGs. Periksa koneksi internet atau coba perbarui kembali.');
        }

        if (! $response->successful()) {
            Log::warning('SDGs API returned an unsuccessful response.', ['status' => $response->status()]);

            return $this->failedResult($cached, 'Data SDGs belum dapat diambil dari layanan Kemendesa untuk kode BPS desa ini.');
        }

        $payload = $response->json();
        if (
            ! is_array($payload)
            || ! is_numeric($payload['average'] ?? null)
            || ! is_array($payload['data'] ?? null)
        ) {
            Log::warning('SDGs API returned an unexpected response shape.');

            return $this->failedResult($cached, 'Format data SDGs dari layanan Kemendesa tidak dikenali.');
        }

        $goals = [];
        foreach (array_values($payload['data']) as $index => $goal) {
            if (! is_array($goal) || ! is_numeric($goal['score'] ?? null)) {
                continue;
            }

            $goals[] = [
                'label' => self::SDGS_GOALS[$index] ?? 'Tujuan SDGs '.($index + 1),
                'score' => (float) $goal['score'],
            ];
        }

        $result = [
            'data' => [
                'average' => (float) $payload['average'],
                'goals' => $goals,
            ],
            'error' => null,
            'updated_at' => now()->toIso8601String(),
        ];
        Cache::put($cacheKey, $result, now()->addYear());

        return $result;
    }

    /**
     * @return array{data: array<string, mixed>|null, error: string|null, updated_at: string|null}
     */
    private function failedResult(mixed $cached, string $message): array
    {
        $cached = $this->isCachedResult($cached) ? $cached : null;

        return [
            'data' => $cached['data'] ?? null,
            'error' => $message.($cached !== null ? ' Data tersimpan sebelumnya tetap ditampilkan.' : ''),
            'updated_at' => $cached['updated_at'] ?? null,
        ];
    }

    private function isCachedResult(mixed $cached): bool
    {
        return is_array($cached)
            && is_array($cached['data'] ?? null)
            && is_string($cached['updated_at'] ?? null);
    }

    private function settings(): VillageStatusSetting
    {
        return VillageStatusSetting::query()->firstOrCreate(
            ['id' => 1],
            ['idm_year' => now()->year],
        );
    }

    /**
     * @return list<int>
     */
    private function availableYears(): array
    {
        return array_reverse(range(self::IDM_MIN_YEAR, max(self::IDM_MIN_YEAR, now()->year)));
    }
}
