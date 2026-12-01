<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'resident_id',
    'email',
    'telegram_id',
    'pin',
    'status',
    'scan_ktp_path',
    'scan_kk_path',
    'selfie_path',
    'review_note',
    'approved_by',
    'approved_at',
    'last_login_at',
])]
#[Hidden(['pin'])]
class ResidentServiceAccount extends Model
{
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ResidentServiceMessage::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ResidentServiceDocument::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ResidentServiceRequest::class);
    }

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }
}
