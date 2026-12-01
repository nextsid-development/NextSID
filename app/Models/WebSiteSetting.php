<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'articles_per_page',
    'hero_mode',
    'hero_static_image_path',
    'hero_enabled',
    'quick_visible_count',
    'quick_shortcuts',
])]
class WebSiteSetting extends Model
{
    protected function casts(): array
    {
        return [
            'hero_enabled' => 'boolean',
            'quick_visible_count' => 'integer',
            'quick_shortcuts' => 'array',
        ];
    }
}
