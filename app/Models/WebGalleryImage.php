<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'album_id',
    'title',
    'caption',
    'source_type',
    'image_path',
    'image_url',
    'sort_order',
    'is_active',
])]
class WebGalleryImage extends Model
{
    public function album(): BelongsTo
    {
        return $this->belongsTo(WebGalleryAlbum::class, 'album_id');
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
