<?php

namespace App\Authorization;

use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class StaffAccess
{
    /**
     * Compute effective capabilities and authorized properties through Laravel Gate.
     */

    public function session(User $user): array
    {
        return ['name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames(),
            'permissions' => collect(config('booking.capabilities'))->filter(fn ($capability) => $user->can($capability))->values(),
            'properties' => Property::orderBy('slug')->get()->filter(fn ($property) => $user->can('view', $property))->values(),
            'manage_master' => $user->can('master.manage')];
    }

    /**
     * Project only the selected property’s staff directory.
     */

    public function members(Property $property)
    {
        return $property->staff()->get()->map(fn ($user) => $user->only('id', 'name', 'email') + ['roles' => $user->getRoleNames()]);
    }

    /**
     * Change one role under lock while protecting global and shared assignments.
     */

    public function assign(User $actor, Property $property, string $id, string $role): array
    {
        return DB::transaction(function () use ($actor, $property, $id, $role) {
            abort_if(strcasecmp($actor->id, $id) === 0, 409, 'Demo administrators cannot alter their own role.');
            $target = $property->staff()->whereKey($id)->lockForUpdate()->first();
            abort_unless($target, 403);
            if (! $actor->can('master.manage')) {
                abort_if($role === 'super-admin' || $target->hasRole('super-admin') || $target->properties()->whereKeyNot($property->id)->exists(), 403);
            }
            $target->syncRoles([$role]);

            return ['ok' => true];
        });
    }
}
