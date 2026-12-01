<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResidentGroup extends Model
{
    protected $fillable = ['category_id', 'name', 'leader_name', 'phone', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GroupCategory::class, 'category_id');
    }
}
