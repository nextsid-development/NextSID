<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VillageIdentity;
use App\Models\VillageMapSetting;
use App\Models\WebSocialLink;
use App\Services\VillageImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class VillageIdentityController extends Controller
{
    private const SOCIAL_PLATFORMS = [
        'facebook' => ['label' => 'Facebook', 'platform' => 'Facebook', 'sort_order' => 10],
        'instagram' => ['label' => 'Instagram', 'platform' => 'Instagram', 'sort_order' => 20],
        'x' => ['label' => 'Twitter / X', 'platform' => 'X', 'sort_order' => 30],
        'youtube' => ['label' => 'YouTube', 'platform' => 'YouTube', 'sort_order' => 40],
        'telegram' => ['label' => 'Telegram', 'platform' => 'Telegram', 'sort_order' => 50],
        'whatsapp' => ['label' => 'WhatsApp', 'platform' => 'WhatsApp', 'sort_order' => 60],
        'tiktok' => ['label' => 'TikTok', 'platform' => 'TikTok', 'sort_order' => 70],
        'threads' => ['label' => 'Threads', 'platform' => 'Threads', 'sort_order' => 80],
        'linkedin' => ['label' => 'LinkedIn', 'platform' => 'LinkedIn', 'sort_order' => 90],
    ];

    public function index(Request $request): View
    {
        return view('admin.village-identity.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'identity' => $this->identity($request),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('admin.village-identity.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'identity' => $this->identity($request),
            'socialPlatforms' => array_map(
                fn (array $platform): string => $platform['label'],
                self::SOCIAL_PLATFORMS,
            ),
            'socialUrls' => $this->socialUrls(),
        ]);
    }

    public function officeLocation(Request $request): View
    {
        $identity = $this->identity($request);

        return view('admin.village-identity.office-location', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'identity' => $identity,
            'mapConfig' => $this->mapSettings()->clientConfig(
                $identity->office_latitude,
                $identity->office_longitude,
            ),
        ]);
    }

    public function updateOfficeLocation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'office_latitude' => ['required', 'numeric', 'between:-85,85'],
            'office_longitude' => ['required', 'numeric', 'between:-180,180'],
            'zoom' => ['required', 'integer', 'between:3,20'],
        ]);
        $identity = $this->identity($request);
        $settings = $this->mapSettings();

        DB::transaction(function () use ($identity, $settings, $data, $request): void {
            $identity->fill([
                'office_latitude' => $data['office_latitude'],
                'office_longitude' => $data['office_longitude'],
                'updated_by' => $request->user()->getAuthIdentifier(),
            ])->save();
            $settings->fill([
                'center_latitude' => $data['office_latitude'],
                'center_longitude' => $data['office_longitude'],
                'zoom' => $data['zoom'],
                'updated_by' => $request->user()->getAuthIdentifier(),
            ])->save();
        });

        return redirect()
            ->to($request->attributes->get('admin_path').'/identitas-desa/lokasi-kantor')
            ->with('status', 'Lokasi kantor desa berhasil disimpan.');
    }

    public function villageBoundary(Request $request): View
    {
        $identity = $this->identity($request);

        return view('admin.village-identity.village-boundary', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'identity' => $identity,
            'mapConfig' => $this->mapSettings()->clientConfig(
                $identity->office_latitude,
                $identity->office_longitude,
            ),
        ]);
    }

    public function updateVillageBoundary(Request $request): RedirectResponse
    {
        $validator = validator($request->all(), [
            'boundary_geojson' => ['nullable', 'json', 'max:2000000'],
            'boundary_fill_color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'boundary_border_color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
        ]);
        $validator->after(function ($validator) use ($request): void {
            $value = $request->input('boundary_geojson');

            if (filled($value) && (! is_string($value) || ! $this->isValidBoundary(json_decode($value, true)))) {
                $validator->errors()->add('boundary_geojson', 'Batas desa harus berupa satu atau lebih poligon GeoJSON yang valid.');
            }
        });
        $data = $validator->validate();
        $identity = $this->identity($request);
        $geometry = filled($data['boundary_geojson'] ?? null)
            ? json_decode($data['boundary_geojson'], true)
            : null;

        $identity->fill([
            'boundary_geojson' => $geometry,
            'boundary_fill_color' => $data['boundary_fill_color'],
            'boundary_border_color' => $data['boundary_border_color'],
            'updated_by' => $request->user()->getAuthIdentifier(),
        ])->save();

        return redirect()
            ->to($request->attributes->get('admin_path').'/identitas-desa/peta-wilayah')
            ->with('status', 'Peta wilayah desa berhasil disimpan.');
    }

    public function clearVillageBoundary(Request $request): RedirectResponse
    {
        $identity = $this->identity($request);
        $identity->fill([
            'boundary_geojson' => null,
            'updated_by' => $request->user()->getAuthIdentifier(),
        ])->save();

        return redirect()
            ->to($request->attributes->get('admin_path').'/identitas-desa/peta-wilayah')
            ->with('status', 'Batas wilayah desa berhasil dikosongkan.');
    }

    public function update(Request $request, VillageImageOptimizer $optimizer): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $socialUrls = $data['social_urls'] ?? [];
        $hasSocialUrls = array_key_exists('social_urls', $data);
        unset($data['social_urls']);

        $identity = $this->identity($request);
        $newPaths = [];
        $oldPaths = [];
        $filePaths = [];
        $slug = $request->attributes->get('village')['slug'];

        try {
            foreach ($this->uploadRules() as $input => $options) {
                $existingPath = $identity->{$options['column']};
                $uploadedFile = $request->file($input);

                if ($uploadedFile !== null) {
                    $path = $uploadedFile->storePublicly('village-identities/'.$slug, 'public');

                    if (! is_string($path) || $path === '') {
                        throw new RuntimeException("The {$input} file could not be stored.");
                    }

                    $newPaths[] = $path;
                    $filePaths[$options['column']] = $path;

                    if ($existingPath !== null) {
                        $oldPaths[] = $existingPath;
                    }
                } elseif ($request->boolean('remove_'.$input)) {
                    $filePaths[$options['column']] = null;

                    if ($existingPath !== null) {
                        $oldPaths[] = $existingPath;
                    }
                } else {
                    $filePaths[$options['column']] = $existingPath;
                }
            }

            foreach ($this->uploadRules() as $input => $_options) {
                unset($data[$input], $data['remove_'.$input]);
            }

            DB::transaction(function () use ($identity, $data, $filePaths, $request, $socialUrls, $hasSocialUrls): void {
                $identity->fill([
                    ...$data,
                    ...$filePaths,
                    'updated_by' => $request->user()->getAuthIdentifier(),
                ])->save();
                if ($hasSocialUrls) {
                    $this->syncSocialLinks($socialUrls);
                }
            });
        } catch (Throwable $exception) {
            foreach ($newPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        foreach ($oldPaths as $path) {
            if (Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
                throw new RuntimeException("The replaced identity file [{$path}] could not be deleted.");
            }

            $optimizer->forgetBackup($slug, $path);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/identitas-desa')
            ->with('status', 'Identitas desa berhasil diperbarui.');
    }

    private function identity(Request $request): VillageIdentity
    {
        $village = $request->attributes->get('village');

        return VillageIdentity::query()->find(1) ?? new VillageIdentity([
            'village_name' => $village['name'],
            'administrative_term' => $village['administrative_term'] ?? 'Desa',
            'subdivision_term' => $village['subdivision_term'] ?? 'Dusun',
            'district_name' => $village['district'] ?? null,
            'regency_name' => $village['regency'] ?? null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function socialUrls(): array
    {
        $keysByPlatform = [];
        foreach (self::SOCIAL_PLATFORMS as $key => $platform) {
            $keysByPlatform[$platform['platform']] = $key;
        }

        return WebSocialLink::query()
            ->whereIn('platform', array_keys($keysByPlatform))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->unique('platform')
            ->mapWithKeys(fn (WebSocialLink $link): array => [
                $keysByPlatform[$link->platform] => $link->url,
            ])
            ->all();
    }

    /**
     * @param  array<string, string|null>  $socialUrls
     */
    private function syncSocialLinks(array $socialUrls): void
    {
        foreach (self::SOCIAL_PLATFORMS as $key => $platform) {
            $links = WebSocialLink::query()
                ->where('platform', $platform['platform'])
                ->orderByDesc('is_active')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
            $url = trim((string) ($socialUrls[$key] ?? ''));

            if ($url === '') {
                $links->each(fn (WebSocialLink $link) => $link->update(['is_active' => false]));

                continue;
            }

            $link = $links->first();
            if ($link === null) {
                WebSocialLink::query()->create([
                    'name' => $platform['label'],
                    'platform' => $platform['platform'],
                    'url' => $url,
                    'sort_order' => $platform['sort_order'],
                    'is_active' => true,
                ]);

                continue;
            }

            $link->update([
                'url' => $url,
                'is_active' => true,
            ]);
            $links->skip(1)->each(fn (WebSocialLink $duplicate) => $duplicate->update(['is_active' => false]));
        }
    }

    private function mapSettings(): VillageMapSetting
    {
        return VillageMapSetting::query()->first() ?? new VillageMapSetting([
            'provider' => 'osm',
            'center_latitude' => -6.2088,
            'center_longitude' => 106.8456,
            'zoom' => 12,
        ]);
    }

    private function isValidBoundary(mixed $geoJson): bool
    {
        if (! is_array($geoJson)) {
            return false;
        }

        if (($geoJson['type'] ?? null) === 'FeatureCollection') {
            $features = $geoJson['features'] ?? null;

            return is_array($features)
                && $features !== []
                && collect($features)->every(fn ($feature): bool => is_array($feature)
                    && ($feature['type'] ?? null) === 'Feature'
                    && $this->isPolygonGeometry($feature['geometry'] ?? null));
        }

        if (($geoJson['type'] ?? null) === 'Feature') {
            return $this->isPolygonGeometry($geoJson['geometry'] ?? null);
        }

        return $this->isPolygonGeometry($geoJson);
    }

    private function isPolygonGeometry(mixed $geometry): bool
    {
        if (! is_array($geometry)) {
            return false;
        }

        $type = $geometry['type'] ?? null;
        $coordinates = $geometry['coordinates'] ?? null;

        if ($type === 'Polygon') {
            return $this->isPolygonCoordinates($coordinates);
        }

        if ($type === 'MultiPolygon' && is_array($coordinates) && $coordinates !== []) {
            return collect($coordinates)->every(fn ($polygon): bool => $this->isPolygonCoordinates($polygon));
        }

        return false;
    }

    private function isPolygonCoordinates(mixed $coordinates): bool
    {
        if (! is_array($coordinates) || $coordinates === []) {
            return false;
        }

        foreach ($coordinates as $ring) {
            if (
                ! is_array($ring)
                || count($ring) < 4
                || ! collect($ring)->every(fn ($position): bool => $this->isMapPosition($position))
                || $ring[0] !== $ring[array_key_last($ring)]
            ) {
                return false;
            }
        }

        return true;
    }

    private function isMapPosition(mixed $position): bool
    {
        return is_array($position)
            && count($position) >= 2
            && is_numeric($position[0])
            && is_numeric($position[1])
            && $position[0] >= -180
            && $position[0] <= 180
            && $position[1] >= -90
            && $position[1] <= 90;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        $rules = [
            'village_name' => ['required', 'string', 'min:3', 'max:100'],
            'administrative_term' => ['nullable', 'string', 'min:2', 'max:50'],
            'subdivision_term' => ['nullable', 'string', 'min:2', 'max:50'],
            'village_code' => ['nullable', 'string', 'max:30'],
            'bps_code' => ['nullable', 'string', 'max:30'],
            'postal_code' => ['nullable', 'digits:5'],
            'head_name' => ['nullable', 'string', 'max:100'],
            'head_nip' => ['nullable', 'string', 'max:50'],
            'office_address' => ['nullable', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'string', 'max:255'],
            'district_name' => ['nullable', 'string', 'max:100'],
            'district_code' => ['nullable', 'string', 'max:30'],
            'district_head_name' => ['nullable', 'string', 'max:100'],
            'district_head_nip' => ['nullable', 'string', 'max:50'],
            'regency_name' => ['nullable', 'string', 'max:100'],
            'regency_code' => ['nullable', 'string', 'max:30'],
            'province_name' => ['nullable', 'string', 'max:100'],
            'province_code' => ['nullable', 'string', 'max:30'],
            'notification_contact_name' => ['nullable', 'string', 'max:100'],
            'notification_contact_phone' => ['nullable', 'string', 'max:30'],
            'notification_contact_role' => ['nullable', 'string', 'max:100'],
            'ecology_land_type' => ['nullable', 'string', 'max:5000'],
            'ecology_topography' => ['nullable', 'string', 'max:5000'],
            'natural_resources' => ['nullable', 'string', 'max:5000'],
            'flora_fauna' => ['nullable', 'string', 'max:5000'],
            'disaster_risk' => ['nullable', 'string', 'max:5000'],
            'local_wisdom' => ['nullable', 'string', 'max:5000'],
            'internet_network_type' => ['nullable', 'string', 'max:5000'],
            'internet_provider' => ['nullable', 'string', 'max:5000'],
            'internet_coverage' => ['nullable', 'string', 'max:5000'],
            'internet_speed' => ['nullable', 'string', 'max:5000'],
            'public_internet_access' => ['nullable', 'string', 'max:5000'],
            'village_status' => ['nullable', Rule::in(['Adat', 'Bukan Adat'])],
            'indigenous_organization' => ['nullable', 'string', 'max:150'],
            'indigenous_territory' => ['nullable', 'string', 'max:5000'],
            'indigenous_rules' => ['nullable', 'string', 'max:5000'],
            'indigenous_regulation' => ['nullable', 'string', 'max:255'],
            'social_urls' => ['nullable', 'array'],
        ];

        foreach (self::SOCIAL_PLATFORMS as $key => $_platform) {
            $rules["social_urls.{$key}"] = ['nullable', 'url:http,https', 'max:500'];
        }

        foreach ($this->uploadRules() as $input => $options) {
            $rules[$input] = $options['rules'];
            $rules['remove_'.$input] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array<string, array{column: string, rules: array<int, mixed>}>
     */
    private function uploadRules(): array
    {
        return [
            'logo' => [
                'column' => 'logo_path',
                'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ],
            'office_photo' => [
                'column' => 'office_photo_path',
                'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            ],
            'indigenous_structure' => [
                'column' => 'indigenous_structure_path',
                'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            ],
            'indigenous_regulation_document' => [
                'column' => 'indigenous_regulation_document_path',
                'rules' => ['nullable', 'file', 'mimes:pdf', 'max:8192'],
            ],
        ];
    }
}
