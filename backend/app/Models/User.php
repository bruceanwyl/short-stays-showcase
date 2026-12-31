<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /**
     * Create UUID-backed staff fixtures.
     *
     * @use HasFactory<UserFactory>
     */

    use HasApiTokens, HasFactory, HasRoles, HasUuids, Notifiable;

    /**
     * List explicit staff memberships before global Gate overrides.
     */

    public function properties()
    {
        return $this->belongsToMany(Property::class);
    }

    /**
     * Check persisted membership for the actual property UUID.
     */

    public function belongsToProperty(string $id): bool
    {
        return $this->properties()->whereKey($id)->exists();
    }

    protected string $guard_name = 'web';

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
        ];
    }
}
