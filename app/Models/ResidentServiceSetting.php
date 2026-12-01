<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResidentServiceSetting extends Model
{
    protected $fillable = ['registration_open'];

    protected function casts(): array
    {
        return ['registration_open' => 'boolean'];
    }
}
