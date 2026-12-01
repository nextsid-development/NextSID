<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'village_name',
    'administrative_term',
    'subdivision_term',
    'village_code',
    'bps_code',
    'postal_code',
    'head_name',
    'head_nip',
    'office_address',
    'office_latitude',
    'office_longitude',
    'boundary_geojson',
    'boundary_fill_color',
    'boundary_border_color',
    'email',
    'phone',
    'mobile',
    'website',
    'district_name',
    'district_code',
    'district_head_name',
    'district_head_nip',
    'regency_name',
    'regency_code',
    'province_name',
    'province_code',
    'notification_contact_name',
    'notification_contact_phone',
    'notification_contact_role',
    'ecology_land_type',
    'ecology_topography',
    'natural_resources',
    'flora_fauna',
    'disaster_risk',
    'local_wisdom',
    'internet_network_type',
    'internet_provider',
    'internet_coverage',
    'internet_speed',
    'public_internet_access',
    'village_status',
    'indigenous_organization',
    'indigenous_territory',
    'indigenous_rules',
    'indigenous_regulation',
    'logo_path',
    'office_photo_path',
    'indigenous_structure_path',
    'indigenous_regulation_document_path',
    'updated_by',
])]
class VillageIdentity extends Model
{
    protected function casts(): array
    {
        return [
            'office_latitude' => 'float',
            'office_longitude' => 'float',
            'boundary_geojson' => 'array',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @param  array<string, mixed>  $configuredVillage
     * @return array<string, mixed>
     */
    public function toVillageContext(array $configuredVillage): array
    {
        $name = $this->village_name ?: $configuredVillage['name'];
        $administrativeTerm = trim((string) ($this->administrative_term ?: 'Desa'));
        $administrativeTerm = $administrativeTerm !== '' ? $administrativeTerm : 'Desa';
        $knownTerms = ['Desa', 'Kelurahan', 'Nagari', 'Gampong', 'Kampung', $administrativeTerm];
        $knownTermsPattern = implode('|', array_map(fn (string $term): string => preg_quote($term, '/'), $knownTerms));
        $nameWithoutTerm = preg_replace('/\A(?:'.$knownTermsPattern.')\s+/iu', '', $name) ?? $name;
        $displayName = $administrativeTerm.' '.$nameWithoutTerm;

        return [
            ...$configuredVillage,
            'name' => $name,
            'administrative_term' => $administrativeTerm,
            'subdivision_term' => trim((string) ($this->subdivision_term ?: 'Dusun')) ?: 'Dusun',
            'display_name' => $displayName,
            'district' => $this->district_name ?: ($configuredVillage['district'] ?? ''),
            'regency' => $this->regency_name ?: ($configuredVillage['regency'] ?? ''),
            'province' => $this->province_name,
            'office_address' => $this->office_address,
            'email' => $this->email,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'website' => $this->website,
            'head_name' => $this->head_name,
            'logo_path' => $this->logo_path,
            'office_photo_path' => $this->office_photo_path,
            'office_latitude' => $this->office_latitude,
            'office_longitude' => $this->office_longitude,
        ];
    }
}
