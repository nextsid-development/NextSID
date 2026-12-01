<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['idm_year'])]
class VillageStatusSetting extends Model
{
    protected function casts(): array
    {
        return [
            'idm_year' => 'integer',
        ];
    }
}
