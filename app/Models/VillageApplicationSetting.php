<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['public_site_enabled', 'maintenance_message'])]
class VillageApplicationSetting extends Model
{
    protected function casts(): array
    {
        return [
            'public_site_enabled' => 'boolean',
        ];
    }
}
