<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'resident_service_account_id',
    'resident_service_type_id',
    'service_name',
    'contact_phone',
    'details',
    'form_data',
    'status',
    'review_note',
    'reviewed_by',
    'reviewed_at',
])]
class ResidentServiceRequest extends Model
{
    public const INCOMPLETE = 0;

    public const UNDER_REVIEW = 1;

    public const AWAITING_SIGNATURE = 2;

    public const READY_FOR_PICKUP = 3;

    public const PICKED_UP = 4;

    public const CANCELLED = 5;

    public const STATUSES = [
        self::INCOMPLETE => 'Belum Lengkap',
        self::UNDER_REVIEW => 'Sedang Diperiksa',
        self::AWAITING_SIGNATURE => 'Menunggu Tandatangan',
        self::READY_FOR_PICKUP => 'Siap Diambil',
        self::PICKED_UP => 'Sudah Diambil',
        self::CANCELLED => 'Dibatalkan',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(ResidentServiceAccount::class, 'resident_service_account_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ResidentServiceType::class, 'resident_service_type_id');
    }

    public function issuedLetter(): HasOne
    {
        return $this->hasOne(IssuedLetter::class, 'service_request_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ResidentServiceRequestDocument::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ResidentServiceRequestStatusLog::class);
    }

    protected function casts(): array
    {
        return [
            'form_data' => 'array',
            'status' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }
}
