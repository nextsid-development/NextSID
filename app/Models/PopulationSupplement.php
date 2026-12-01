<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PopulationSupplement extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function residents(): BelongsToMany
    {
        return $this->belongsToMany(Resident::class, 'population_supplement_members', 'supplement_id', 'resident_id')
            ->withPivot('note')
            ->withTimestamps();
    }
}
