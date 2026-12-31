<?php

namespace App\Http\Controllers;

use App\Authorization\StaffAccess;
use App\Http\Requests\AssignRoleRequest;
use App\Http\Requests\MembersRequest;
use App\Http\Resources\StaffResource;
use App\Models\Property;

/**
 * Handle HTTP requests for staff.
 */

final class StaffController extends Controller
{
    /**
     * Project only the selected property’s staff directory.
     */

    public function members(MembersRequest $request, StaffAccess $service, Property $property)
    {
        return StaffResource::collection($service->members($property));
    }

    /**
     * Apply a role change for an authorized property member.
     */

    public function assignRole(AssignRoleRequest $request, StaffAccess $service, Property $property, string $id)
    {
        return $this->result($service->assign($request->user(), $property, $id, $request->validated('role')));
    }
}
