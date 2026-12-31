<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Map UUIDs and relationships for the permission entity.
 */

final class Permission extends \Spatie\Permission\Models\Permission
{
    use HasUuids;
}
