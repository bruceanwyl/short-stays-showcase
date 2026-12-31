<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Map UUIDs and relationships for the role entity.
 */

final class Role extends \Spatie\Permission\Models\Role
{
    use HasUuids;
}
