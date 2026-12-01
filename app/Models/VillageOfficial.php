<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['position', 'name', 'nik', 'resident_id', 'nip', 'phone', 'email', 'photo_path', 'sort_order', 'is_active'])]
class VillageOfficial extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->resident?->name ?? $this->name;
    }

    public function getDisplayNikAttribute(): ?string
    {
        return $this->resident?->nik ?? $this->nik;
    }

    public function isHeadOfDusun(): bool
    {
        $position = Str::of($this->position)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->trim()
            ->value();

        foreach (config('dusun-head-positions', []) as $title) {
            if ($position === $title || str_starts_with($position, $title.' ')) {
                return true;
            }
        }

        return false;
    }
}
