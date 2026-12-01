<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'village_official_id',
    'user_id',
    'official_name',
    'official_position',
    'attendance_date',
    'check_in_at',
    'check_in_ip',
    'check_out_at',
    'check_out_ip',
    'check_out_reason',
])]
class AttendanceRecord extends Model
{
    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function official(): BelongsTo
    {
        return $this->belongsTo(VillageOfficial::class, 'village_official_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
