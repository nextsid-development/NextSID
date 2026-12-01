<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

#[Fillable(['name', 'email', 'password', 'is_admin', 'role', 'is_active', 'user_group_id', 'village_official_id', 'dusun_region_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if ($user->user_group_id !== null || ! Schema::hasTable('user_groups')) {
                return;
            }

            $groupSlug = $user->isVillageAdministrator() ? 'administrator' : 'operator';
            $user->user_group_id = UserGroup::query()->where('slug', $groupSlug)->value('id');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function isVillageAdministrator(): bool
    {
        return $this->is_admin || $this->role === 'administrator';
    }

    public function canAccessAdmin(): bool
    {
        return $this->is_active && ($this->isVillageAdministrator() || $this->role === 'operator');
    }

    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class);
    }

    public function villageOfficial(): BelongsTo
    {
        return $this->belongsTo(VillageOfficial::class);
    }

    public function dusunRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'dusun_region_id');
    }

    public function isPreviewAccount(): bool
    {
        return $this->userGroup?->slug === 'preview';
    }

    public function isDusunHeadAccount(): bool
    {
        return $this->userGroup?->slug === 'kepala-dusun';
    }

    public function hasGroupPermission(string $moduleKey, int $permission = 1): bool
    {
        if ($this->isVillageAdministrator()) {
            return true;
        }

        $this->loadMissing('userGroup.permissions');
        $group = $this->userGroup;

        if (! $group?->is_active) {
            return false;
        }

        $row = $group->permissions->firstWhere('module_key', $moduleKey);

        return $row !== null && ((int) $row->permissions & $permission) === $permission;
    }
}
