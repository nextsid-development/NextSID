<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageRecord extends Model
{
    protected $fillable = [
        'record_type',
        'resident_id',
        'code',
        'title',
        'description',
        'metadata',
        'record_date',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'record_date' => 'date',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function whatsappUrl(): ?string
    {
        $metadata = is_array($this->metadata) ? $this->metadata : [];
        $number = preg_replace('/\D+/', '', (string) (
            $metadata['whatsapp']
            ?? $metadata['seller_phone']
            ?? $metadata['phone']
            ?? $metadata['telepon']
            ?? ''
        ));

        if (str_starts_with($number, '0')) {
            $number = '62'.substr($number, 1);
        } elseif (str_starts_with($number, '8')) {
            $number = '62'.$number;
        }

        if (strlen($number) < 8 || strlen($number) > 15) {
            return null;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode('Halo, saya tertarik dengan '.$this->title);
    }

    public function mapUrl(string $villageName): ?string
    {
        $metadata = is_array($this->metadata) ? $this->metadata : [];
        if (! filter_var($metadata['map_public'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $latitude = $metadata['latitude'] ?? null;
        $longitude = $metadata['longitude'] ?? null;
        if (
            is_numeric($latitude) && is_numeric($longitude)
            && (float) $latitude >= -90 && (float) $latitude <= 90
            && (float) $longitude >= -180 && (float) $longitude <= 180
        ) {
            $location = $latitude.','.$longitude;
        } else {
            $location = trim((string) ($metadata['location'] ?? ''));
            if ($location === '') {
                return null;
            }

            $location .= ', '.$villageName;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($location);
    }
}
