<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['source', 'album_id', 'image_count'])]
class WebSliderSetting extends Model
{
    public function album(): BelongsTo
    {
        return $this->belongsTo(WebGalleryAlbum::class, 'album_id');
    }

    protected function casts(): array
    {
        return [
            'image_count' => 'integer',
        ];
    }
}
