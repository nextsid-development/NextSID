<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'kind',
    'code',
    'number_format',
    'logo_source',
    'garuda_logo_path',
    'form_fields',
    'template',
    'sort_order',
    'is_active',
])]
class LetterFormat extends Model
{
    public const TEMPLATE_FIELDS = [
        'nomor_surat',
        'tanggal_surat',
        'kode_surat',
        'jenis_surat',
        'nama_desa',
        'jabatan_penandatangan',
        'nama_penandatangan',
        'nip_penandatangan',
        'nama',
        'nik',
        'alamat',
        'keperluan',
    ];

    public function serviceTypes(): HasMany
    {
        return $this->hasMany(ResidentServiceType::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(IssuedLetter::class);
    }

    protected function casts(): array
    {
        return [
            'form_fields' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
