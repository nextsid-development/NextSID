<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'provider',
    'mapbox_token',
    'esri_api_key',
    'map_type',
    'center_latitude',
    'center_longitude',
    'zoom',
    'updated_by',
])]
class VillageMapSetting extends Model
{
    protected function casts(): array
    {
        return [
            'mapbox_token' => 'encrypted',
            'esri_api_key' => 'encrypted',
            'center_latitude' => 'float',
            'center_longitude' => 'float',
            'zoom' => 'integer',
        ];
    }

    /**
     * @return array<string, float|int|string|null>
     */
    public function clientConfig(?float $latitude = null, ?float $longitude = null): array
    {
        return [
            'mapboxToken' => $this->mapbox_token,
            'mapType' => (string) ($this->map_type ?: '1'),
            'latitude' => $latitude ?? $this->center_latitude,
            'longitude' => $longitude ?? $this->center_longitude,
            'zoom' => $this->zoom,
        ];
    }
}
