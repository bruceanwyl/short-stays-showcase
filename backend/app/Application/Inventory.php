<?php

namespace App\Application;

use App\Domain\Booking;
use App\Domain\Cancellation;
use App\Models\MaintenanceBlock;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Coordinate property operations for inventory.
 */

final class Inventory
{
    /**
     * Check existing inventory commitments before resizing the pool.
     */

    public function updatePool(Property $property, string $id, array $v)
    {
        return DB::transaction(function () use ($property, $id, $v) {
            $pool = ResourcePool::atProperty($property)->where('id', $id)->lockForUpdate()->first();
            abort_unless($pool, 404);
            $now = Booking::clock();
            $today = $now->setTimezone(Cancellation::TIMEZONE)->toDateString();
            $dates = array_map(fn ($i) => CarbonImmutable::parse($today)->addDays($i)->toDateString(), range(0, 1125));
            foreach (Booking::capacity($id, $dates, $now) as $day) {
                if ($v['capacity'] < $day['held'] + $day['confirmed'] + $day['blocked']) {
                    abort(409, 'Capacity cannot be lowered below committed or held inventory.');
                }
            }
            if (RoomType::atProperty($property)->where('resource_pool_id', $id)->where('tokens_required', '>', $v['capacity'])->exists()) {
                abort(409, 'Capacity cannot be lower than an existing listing token requirement.');
            }
            ResourcePool::atProperty($property)->where('id', $id)->update([...$v, 'updated_at' => $now]);

            return ['ok' => true];
        });
    }

    /**
     * Remove physical stock only when all dependent records are absent.
     */

    public function deletePool(Property $property, string $id)
    {
        return DB::transaction(function () use ($property, $id) {
            $p = ResourcePool::atProperty($property)->where('id', $id)->lockForUpdate()->first();
            abort_unless($p, 404);
            foreach ([RoomType::class, Reservation::class, MaintenanceBlock::class] as $table) {
                abort_if($table::query()->where('resource_pool_id', $id)->exists(), 409, 'Only an unused physical inventory pool can be deleted.');
            }
            ResourcePool::atProperty($property)->where('id', $id)->delete();

            return ['ok' => true];
        });
    }

    /**
     * Create physical stock in the selected property.
     */

    public function createPool(Property $property, array $v)
    {
        return ['id' => ResourcePool::create(['property_id' => $property->id, ...$v, 'created_at' => now(), 'updated_at' => now()])->id];
    }

    /**
     * Reserve maintenance capacity under the physical pool lock.
     */

    public function createClosure(Property $property, array $v)
    {
        return DB::transaction(function () use ($property, $v) {
            $pool = ResourcePool::atProperty($property)->where('id', $v['resource_pool_id'])->lockForUpdate()->first();
            $a = CarbonImmutable::parse($v['start_date']);
            $b = CarbonImmutable::parse($v['end_date']);
            abort_if($a->diffInDays($b) > 1125, 422, 'Closure exceeds the booking horizon.');
            $dates = [];
            for ($d = $a; $d < $b; $d = $d->addDay()) {
                $dates[] = $d->toDateString();
            }
            foreach (Booking::capacity($pool->id, $dates, Booking::clock()) as $day) {
                abort_if($day['available'] < $v['tokens'], 409, 'Closure would exceed remaining capacity on '.$day['night']);
            }

            return ['id' => MaintenanceBlock::create([...$v, 'created_at' => now(), 'updated_at' => now()])->id];
        });
    }

    /**
     * Replace a closure after crediting its existing allocation.
     */

    public function updateClosure(Property $property, string $id, array $v)
    {
        return DB::transaction(function () use ($property, $v, $id) {
            $pool = ResourcePool::atProperty($property)->where('id', $v['resource_pool_id'])->lockForUpdate()->first();
            $block = MaintenanceBlock::atProperty($property)->where('id', $id)->lockForUpdate()->first();
            abort_unless($block, 404);
            abort_if($block->resource_pool_id != $v['resource_pool_id'], 422, 'An existing closure cannot move pools.');
            $a = CarbonImmutable::parse($v['start_date']);
            $b = CarbonImmutable::parse($v['end_date']);
            abort_if($a->diffInDays($b) > 1125, 422, 'Closure exceeds the booking horizon.');
            $dates = [];
            for ($d = $a; $d < $b; $d = $d->addDay()) {
                $dates[] = $d->toDateString();
            }
            foreach (Booking::capacity($pool->id, $dates, Booking::clock()) as $day) {
                abort_if($v['tokens'] > $day['available'] + ($day['night'] >= $block->start_date && $day['night'] < $block->end_date ? $block->tokens : 0), 409, 'Closure would exceed remaining capacity on '.$day['night']);
            }
            MaintenanceBlock::atProperty($property)->where('id', $id)->update([...$v, 'updated_at' => now()]);

            return ['id' => $id];
        });
    }

    /**
     * Release maintenance inventory under the pool lock.
     */

    public function deleteClosure(Property $property, string $id)
    {
        $block = MaintenanceBlock::atProperty($property)->find($id);
        abort_unless($block, 404);
        DB::transaction(function () use ($property, $block, $id) {
            ResourcePool::atProperty($property)->where('id', $block->resource_pool_id)->lockForUpdate()->first();
            MaintenanceBlock::atProperty($property)->where('id', $id)->delete();
        });

        return ['ok' => true];
    }
}
