<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['text', 'link_type', 'url', 'article_id', 'sort_order', 'is_active'])]
class WebTicker extends Model
{
    public function article(): BelongsTo
    {
        return $this->belongsTo(WebArticle::class, 'article_id');
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
