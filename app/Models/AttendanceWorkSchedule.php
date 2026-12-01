<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['weekday', 'start_time', 'end_time', 'is_workday'])]
class AttendanceWorkSchedule extends Model
{
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'is_workday' => 'boolean',
        ];
    }
}
