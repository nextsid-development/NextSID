<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PopulationLog extends Model
{
    protected $fillable = ['resident_id', 'action', 'description', 'performed_by', 'changes'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }
}
