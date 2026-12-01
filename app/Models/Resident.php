<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'nik',
    'kk_number',
    'name',
    'gender',
    'birth_date',
    'address',
    'dusun',
    'rt',
    'rw',
    'status',
    'family_id',
    'region_id',
    'family_relationship',
    'opensid_data',
])]
class Resident extends Model
{
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function serviceAccount(): HasOne
    {
        return $this->hasOne(ResidentServiceAccount::class);
    }

    public function lapakProducts(): HasMany
    {
        return $this->hasMany(VillageRecord::class)->where('record_type', 'lapak-product');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'opensid_data' => 'array',
        ];
    }
}
