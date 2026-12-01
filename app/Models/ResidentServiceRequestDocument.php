<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'resident_service_request_id',
    'resident_service_document_id',
    'requirement_name',
])]
class ResidentServiceRequestDocument extends Model
{
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ResidentServiceRequest::class, 'resident_service_request_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ResidentServiceDocument::class, 'resident_service_document_id');
    }
}
