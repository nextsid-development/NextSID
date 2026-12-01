<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'resident_service_account_id',
    'sender_type',
    'subject',
    'body',
    'is_read',
    'read_at',
    'is_archived',
])]
class ResidentServiceMessage extends Model
{
    public const SENDER_RESIDENT = 'resident';

    public const SENDER_VILLAGE = 'village';

    public function account(): BelongsTo
    {
        return $this->belongsTo(ResidentServiceAccount::class, 'resident_service_account_id');
    }

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'is_archived' => 'boolean',
        ];
    }
}
