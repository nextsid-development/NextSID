<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VillageIdentity;
use App\Models\VillageMapFeature;
use App\Models\VillageMapSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VillageMapController extends Controller
{
    private const FEATURE_TYPES = [
        'rencana' => 'Rencana',
        'titik' => 'Titik',
        'garis' => 'Garis',
        'jalur' => 'Jalur',
        'area' => 'Area',
        'poligon' => 'Poligon',
    ];

    public function settings(Request $request): View
    {
        return view('admin.maps.settings', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'settings' => $this->settingsModel(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = $this->settingsModel();
        $data = $request->validate([
            'map_type' => ['required', Rule::in(['1', '2', '3', '4', '5'])],
            'mapbox_token' => ['nullable', 'string', 'max:500'],
            'remove_mapbox_token' => ['nullable', 'boolean'],
        ]);

        $hasMapboxToken = filled($data['mapbox_token'] ?? null)
            || (filled($settings->mapbox_token) && ! $request->boolean('remove_mapbox_token'));

        if (in_array($data['map_type'], ['3', '4', '5'], true) && ! $hasMapboxToken) {
            return back()->withErrors(['mapbox_token' => 'Masukkan Mapbox public access token untuk menggunakan peta Mapbox.'])->withInput();
        }

        if (filled($data['mapbox_token'] ?? null)) {
            $settings->mapbox_token = $data['mapbox_token'];
        }

        if ($request->boolean('remove_mapbox_token')) {
            $settings->mapbox_token = null;
        }

        $settings->fill([
            'map_type' => $data['map_type'],
            'updated_by' => $request->user()->getAuthIdentifier(),
        ])->save();

        return redirect()
            ->to($request->attributes->get('admin_path').'/pemetaan/pengaturan')
            ->with('status', 'Pengaturan peta berhasil disimpan.');
    }

    public function map(Request $request): View
    {
        $identity = VillageIdentity::query()->find(1);

        return view('admin.maps.map', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'mapConfig' => $this->settingsModel()->clientConfig(
                $identity?->office_latitude,
                $identity?->office_longitude,
            ),
            'boundary' => $identity?->boundary_geojson ? [
                'geojson' => $identity->boundary_geojson,
                'fillColor' => $identity->boundary_fill_color ?: '#e7f2ff',
                'borderColor' => $identity->boundary_border_color ?: '#206bc4',
            ] : null,
            'officeLocation' => $identity?->office_latitude !== null && $identity?->office_longitude !== null ? [
                'latitude' => $identity->office_latitude,
                'longitude' => $identity->office_longitude,
                'name' => $identity->village_name,
            ] : null,
            'features' => VillageMapFeature::query()->orderBy('name')->get(),
        ]);
    }

    public function features(Request $request, string $type): View
    {
        $this->ensureFeatureType($type);

        return view('admin.maps.features.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'type' => $type,
            'typeLabel' => self::FEATURE_TYPES[$type],
            'features' => VillageMapFeature::query()->where('type', $type)->orderBy('name')->paginate(15),
        ]);
    }

    public function createFeature(Request $request, string $type): View
    {
        $this->ensureFeatureType($type);

        return $this->featureForm($request, $type, new VillageMapFeature);
    }

    public function storeFeature(Request $request, string $type): RedirectResponse
    {
        $this->ensureFeatureType($type);
        $data = $this->validateFeature($request, $type);
        VillageMapFeature::query()->create([
            ...$data,
            'type' => $type,
            'created_by' => $request->user()->getAuthIdentifier(),
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/pemetaan/'.$type)
            ->with('status', self::FEATURE_TYPES[$type].' berhasil ditambahkan.');
    }

    public function editFeature(Request $request, string $type, VillageMapFeature $feature): View
    {
        $this->ensureFeatureType($type);
        abort_unless($feature->type === $type, 404);

        return $this->featureForm($request, $type, $feature);
    }

    public function updateFeature(Request $request, string $type, VillageMapFeature $feature): RedirectResponse
    {
        $this->ensureFeatureType($type);
        abort_unless($feature->type === $type, 404);
        $feature->update($this->validateFeature($request, $type));

        return redirect()
            ->to($request->attributes->get('admin_path').'/pemetaan/'.$type)
            ->with('status', self::FEATURE_TYPES[$type].' berhasil diperbarui.');
    }

    public function deleteFeature(Request $request, string $type, VillageMapFeature $feature): RedirectResponse
    {
        $this->ensureFeatureType($type);
        abort_unless($feature->type === $type, 404);
        $feature->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/pemetaan/'.$type)
            ->with('status', self::FEATURE_TYPES[$type].' berhasil dihapus.');
    }

    private function featureForm(Request $request, string $type, VillageMapFeature $feature): View
    {
        return view('admin.maps.features.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'type' => $type,
            'typeLabel' => self::FEATURE_TYPES[$type],
            'feature' => $feature,
            'mapConfig' => $this->mapConfig(),
        ]);
    }

    private function settingsModel(): VillageMapSetting
    {
        return VillageMapSetting::query()->first() ?? new VillageMapSetting([
            'provider' => 'osm',
            'map_type' => '1',
            'center_latitude' => -6.2088,
            'center_longitude' => 106.8456,
            'zoom' => 12,
        ]);
    }

    /**
     * @return array<string, float|int|string|null>
     */
    private function mapConfig(): array
    {
        $identity = VillageIdentity::query()->find(1);

        return $this->settingsModel()->clientConfig(
            $identity?->office_latitude,
            $identity?->office_longitude,
        );
    }

    /**
     * @return array{name: string, description: ?string, geometry: array<string, mixed>}
     */
    private function validateFeature(Request $request, string $type): array
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'geometry' => ['required', 'json', 'max:1000000'],
        ]);
        $validator->after(function ($validator) use ($request, $type): void {
            $geometry = json_decode((string) $request->input('geometry'), true);

            if (! is_array($geometry) || ! $this->isValidGeometry($geometry, $type)) {
                $validator->errors()->add('geometry', 'Gambar peta belum valid atau jenis geometri tidak sesuai. Gambarkan ulang pada peta.');
            }
        });
        $data = $validator->validate();

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'geometry' => json_decode($data['geometry'], true),
        ];
    }

    /**
     * @param  array<string, mixed>  $geometry
     */
    private function isValidGeometry(array $geometry, string $type): bool
    {
        $geometryType = $geometry['type'] ?? null;
        $coordinates = $geometry['coordinates'] ?? null;
        $requiredGeometry = match ($type) {
            'titik' => 'Point',
            'garis', 'jalur' => 'LineString',
            'area', 'poligon' => 'Polygon',
            default => null,
        };

        if (
            ! in_array($geometryType, ['Point', 'LineString', 'Polygon'], true)
            || ($requiredGeometry !== null && $geometryType !== $requiredGeometry)
        ) {
            return false;
        }

        if ($geometryType === 'Point') {
            return $this->isPosition($coordinates);
        }

        if ($geometryType === 'LineString') {
            return is_array($coordinates)
                && count($coordinates) >= 2
                && collect($coordinates)->every(fn ($position): bool => $this->isPosition($position));
        }

        if (! is_array($coordinates) || $coordinates === []) {
            return false;
        }

        foreach ($coordinates as $ring) {
            if (
                ! is_array($ring)
                || count($ring) < 4
                || ! collect($ring)->every(fn ($position): bool => $this->isPosition($position))
                || $ring[0] !== $ring[array_key_last($ring)]
            ) {
                return false;
            }
        }

        return true;
    }

    private function isPosition(mixed $position): bool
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

    private function ensureFeatureType(string $type): void
    {
        abort_unless(array_key_exists($type, self::FEATURE_TYPES), 404);
    }
}
