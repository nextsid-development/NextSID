<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'resident_service_request_id',
    'from_status',
    'to_status',
    'actor_type',
    'changed_by',
    'note',
])]
class ResidentServiceRequestStatusLog extends Model
{
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ResidentServiceRequest::class, 'resident_service_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
