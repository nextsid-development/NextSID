<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'letter_number',
    'letter_type',
    'letter_format_id',
    'service_request_id',
    'resident_id',
    'recipient_name',
    'recipient_address',
    'template_values',
    'letter_date',
    'subject',
    'body',
    'status',
    'created_by',
    'issued_by',
    'issued_at',
    'cancelled_by',
    'cancelled_at',
    'cancellation_reason',
])]
class IssuedLetter extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_CANCELLED = 'cancelled';

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function format(): BelongsTo
    {
        return $this->belongsTo(LetterFormat::class, 'letter_format_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ResidentServiceRequest::class, 'service_request_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'template_values' => 'array',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
