<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'required_documents', 'letter_format_id', 'sort_order', 'is_active'])]
class ResidentServiceType extends Model
{
    public function letterFormat(): BelongsTo
    {
        return $this->belongsTo(LetterFormat::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ResidentServiceRequest::class);
    }

    protected function casts(): array
    {
        return [
            'required_documents' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
