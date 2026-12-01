<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'resident_service_account_id',
    'document_type',
    'name',
    'original_name',
    'path',
    'mime_type',
    'size_bytes',
])]
class ResidentServiceDocument extends Model
{
    public function account(): BelongsTo
    {
        return $this->belongsTo(ResidentServiceAccount::class, 'resident_service_account_id');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ResidentServiceRequestDocument::class);
    }
}
