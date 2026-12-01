<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VillageTheme extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'category',
        'version',
        'description',
        'path',
        'thumbnail_path',
        'is_system',
        'is_active',
        'options',
        'manifest',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'options' => 'array',
            'manifest' => 'array',
        ];
    }
}
