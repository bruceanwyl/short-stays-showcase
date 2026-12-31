<?php

namespace App\Application;

use App\Models\Property;
use App\Models\RatePlan;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Coordinate property operations for plans.
 */

final class Plans
{
    /**
     * Attach a new commercial offer to the validated room.
     */

    public function createPlan(Property $property, array $v)
    {
        if ($v['adjustment_type'] === 'percentage_down' && $v['adjustment_value'] > 10000) {
            throw ValidationException::withMessages(['adjustment_value' => 'Percentage discount must not exceed 100%.']);
        }
        $room = RoomType::atProperty($property)->find($v['room_type_id']);

        return DB::transaction(function () use ($property, $v, $room) {
            ResourcePool::atProperty($property)->where('id', $room->resource_pool_id)->lockForUpdate()->first();

            return ['id' => RatePlan::create([...$v, 'discount_basis_points' => 0, 'created_at' => now(), 'updated_at' => now()])->id];
        });
    }

    /**
     * Edit discounts while retaining an active plan on published rooms.
     */

    public function updatePlan(Property $property, string $id, array $v)
    {
        if (($v['adjustment_type'] ?? 'percentage_down') === 'percentage_down' && ($v['adjustment_value'] ?? 0) > 10000) {
            throw ValidationException::withMessages(['adjustment_value' => 'Percentage discount must not exceed 100%.']);
        }
        $plan = RatePlan::atProperty($property)->find($id);
        abort_unless($plan, 404);
        $room = RoomType::atProperty($property)->find($plan->room_type_id);
        DB::transaction(function () use ($property, $id, $room, $v) {
            ResourcePool::atProperty($property)->where('id', $room->resource_pool_id)->lockForUpdate()->first();
            if (isset($v['active']) && ! $v['active'] && $room->published) {
                abort_unless(RatePlan::atProperty($property)->where('room_type_id', $room->id)->where('id', '!=', $id)->where('active', true)->exists(), 422, 'A published listing must have an active rate plan.');
            }
            RatePlan::atProperty($property)->where('id', $id)->update([...$v, 'updated_at' => now()]);
        });

        return ['ok' => true];
    }
}
