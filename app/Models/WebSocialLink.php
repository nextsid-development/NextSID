<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'platform', 'url', 'image_path', 'sort_order', 'is_active'])]
class WebSocialLink extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
