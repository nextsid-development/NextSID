<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'widget_key',
    'title',
    'widget_type',
    'content',
    'image_path',
    'settings',
    'sort_order',
    'is_active',
])]
class WebWidget extends Model
{
    public const TYPE_SYSTEM = 'system';

    public const TYPE_CUSTOM = 'custom';

    public function supportsPublicRendering(): bool
    {
        return $this->widget_type === self::TYPE_CUSTOM
            || in_array($this->widget_key, [
                'menu_kategori',
                'statistik',
                'arsip_artikel',
                'galeri',
                'aparatur_desa',
                'statistik_pengunjung',
                'peta_wilayah_desa',
                'peta_lokasi_kantor',
                'waktu_shalat',
                'cuaca',
                'keuangan',
            ], true);
    }

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
