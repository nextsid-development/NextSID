<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'title',
    'slug',
    'description',
    'sort_order',
    'is_active',
    'is_featured',
])]
class WebGalleryAlbum extends Model
{
    public function images(): HasMany
    {
        return $this->hasMany(WebGalleryImage::class, 'album_id');
    }

    public function activeImages(): HasMany
    {
        return $this->images()->where('is_active', true);
    }

    public function coverImage(): HasOne
    {
        return $this->hasOne(WebGalleryImage::class, 'album_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }
}
