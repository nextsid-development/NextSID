<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'category_id',
    'created_by',
    'title',
    'slug',
    'excerpt',
    'image_path',
    'body',
    'status',
    'published_at',
    'is_featured',
    'comments_enabled',
])]
class WebArticle extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public function category(): BelongsTo
    {
        return $this->belongsTo(WebCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'comments_enabled' => 'boolean',
        ];
    }
}
