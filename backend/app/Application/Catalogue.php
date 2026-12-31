<?php

namespace App\Application;

use App\Domain\Booking;
use App\Domain\Cancellation;
use App\Domain\Pricing;
use App\Domain\PricingRules;
use App\Models\CancellationPolicy;
use App\Models\DailyRate;
use App\Models\PolicyRevision;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Coordinate property operations for catalogue.
 */

final class Catalogue
{
    /**
     * Create an unpublished room with its own or a shared pool.
     */

    public function createRoom(Property $property, array $v)
    {
        return DB::transaction(function () use ($property, $v) {
            $poolId = $v['resource_pool_id'] ?? ResourcePool::create(['property_id' => $property->id,
                'name' => $v['name'].' pool',
                'capacity' => $v['capacity'],
                'created_at' => now(),
                'updated_at' => now()])->id;
            $pool = ResourcePool::atProperty($property)->where('id', $poolId)->lockForUpdate()->first();
            abort_if($v['tokens_required'] > $pool->capacity, 422, 'Required tokens exceed pool capacity.');
            $id = RoomType::create(['resource_pool_id' => $poolId,
                'name' => $v['name'],
                'slug' => Str::slug($v['name']).'-'.Str::lower(Str::random(8)),
                'description' => $v['description'],
                'tokens_required' => $v['tokens_required'],
                'base_nightly_cents' => $v['base_nightly_cents'],
                'cancellation_policy_id' => $v['cancellation_policy_id'],
                'min_stay' => $v['min_stay'] ?? 1,
                'max_stay' => $v['max_stay'] ?? 30,
                'published' => false,
                'created_at' => now(),
                'updated_at' => now()])->id;
            $room = RoomType::atProperty($property)->find($id);
            $c = Pricing::defaults($room);
            $c['basis'] = $v['basis'];
            $c['dow'] = [];
            $c['seasons'] = [];
            $c['deposit_mode'] = 'none';
            $c['deposit_cents'] = 0;
            $c['extra_guest_cents'] = 0;
            if (isset($v['copy_from'])) {
                $source = RoomType::atProperty($property)->find($v['copy_from']);
                $c = Pricing::config($source);
                $c['overrides'] = [];
            }
            if (isset($v['pricing_config'])) {
                $c = PricingRules::validate(array_replace($c, $v['pricing_config']));
            }
            $c['basis'] = $v['basis'];
            $c = PricingRules::validate($c);
            RoomType::atProperty($property)->where('id', $id)->update(['pricing_config' => json_encode($c)]);
            RatePlan::create(['room_type_id' => $id,
                'name' => 'Standard rate',
                'discount_basis_points' => 0,
                'minimum_nights' => 1,
                'created_at' => now(),
                'updated_at' => now()]);
            if (isset($v['copy_from'])) {
                RatePlan::atProperty($property)->where('room_type_id', $id)->delete();
                foreach (RatePlan::atProperty($property)->where('room_type_id', $v['copy_from'])->get() as $plan) {
                    $data = $plan->getAttributes();
                    unset($data['id']);
                    $data['room_type_id'] = $id;
                    $data['created_at'] = now();
                    $data['updated_at'] = now();
                    RatePlan::create($data);
                }
            }
            Pricing::rebuild(RoomType::atProperty($property)->find($id));

            return ['id' => $id];
        });
    }

    /**
     * Save presentation and guard token changes against live commitments.
     */

    public function roomDetails(Property $property, string $id, array $v)
    {
        $room = RoomType::atProperty($property)->find($id);
        abort_unless($room, 404);

        return DB::transaction(function () use ($property, $id, $room, $v) {
            $pool = ResourcePool::atProperty($property)->where('id', $room->resource_pool_id)->lockForUpdate()->first();
            $current = RoomType::atProperty($property)->find($id);
            abort_if($v['tokens_required'] > $pool->capacity, 422, 'Required tokens exceed pool capacity.');
            if ($current->tokens_required != $v['tokens_required']) {
                abort_if(Reservation::atProperty($property)->where('room_type_id', $id)->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($h) => $h->where('status', 'held')->where('expires_at', '>', Booking::clock())))->exists(), 409, 'Token requirements cannot change while bookings or live holds exist.');
            }
            RoomType::atProperty($property)->where('id', $id)->update([...$v, 'updated_at' => now()]);
            Pricing::rebuild(RoomType::atProperty($property)->find($id));

            return ['ok' => true];
        });
    }

    /**
     * Remove an unused draft without erasing booking history.
     */

    public function deleteRoom(Property $property, string $id)
    {
        $room = RoomType::atProperty($property)->find($id);
        abort_unless($room, 404);

        return DB::transaction(function () use ($property, $id, $room) {
            ResourcePool::atProperty($property)->where('id', $room->resource_pool_id)->lockForUpdate()->first();
            $current = RoomType::atProperty($property)->find($id);
            abort_unless($current, 404);
            abort_if($current->published || Reservation::atProperty($property)->where('room_type_id', $id)->exists(), 409, 'Only unpublished accommodation without reservation history can be deleted.');
            RatePlan::atProperty($property)->where('room_type_id', $id)->delete();
            RoomType::atProperty($property)->where('id', $id)->delete();

            return ['ok' => true];
        });
    }

    /**
     * Check listing readiness before changing public visibility.
     */

    public function publication(Property $property, string $id, array $v)
    {
        $room = RoomType::atProperty($property)->find($id);
        abort_unless($room, 404);
        DB::transaction(function () use ($property, $id, $room, $v) {
            ResourcePool::atProperty($property)->where('id', $room->resource_pool_id)->lockForUpdate()->first();
            if ($v['published']) {
                $current = RoomType::atProperty($property)->find($id);
                $c = Pricing::config($current);
                $today = Booking::clock()->setTimezone(Cancellation::TIMEZONE)->toDateString();
                $last = Pricing::lastNight($c, Booking::clock());
                abort_if($last < $today || ! DailyRate::atProperty($property)->where('room_type_id', $id)->whereBetween('night', [$today, $last])->exists(), 422, 'Configure at least one priced night within the booking window before publishing.');
                abort_unless(RatePlan::atProperty($property)->where('room_type_id', $id)->where('active', true)->exists(), 422, 'Add an active rate plan before publishing.');
            }RoomType::atProperty($property)->where('id', $id)->update($v);
        });

        return ['ok' => true];
    }

    /**
     * Preview the selected room’s materialized rates and capacity.
     */

    public function roomCalendar(Property $property, string $id, array $d)
    {
        return Booking::calendar($id, $d['start_date'], $d['end_date'], Booking::clock());
    }

    /**
     * Save the base accommodation rate and rebuild its calendar.
     */

    public function updateRoom(Property $property, string $id, array $v)
    {
        $room = RoomType::atProperty($property)->find($id);
        abort_unless($room, 404);
        DB::transaction(function () use ($property, $id, $room, $v) {
            ResourcePool::atProperty($property)->where('id', $room->resource_pool_id)->lockForUpdate()->first();
            $current = RoomType::atProperty($property)->find($id);
            RoomType::atProperty($property)->where('id', $id)->update([...$v, 'updated_at' => now()]);
            Pricing::rebuild(RoomType::atProperty($property)->find($id));
        });

        return ['ok' => true];
    }

    /**
     * Validate a full pricing configuration and refresh its calendar.
     */

    public function updatePricing(Property $property, string $id, array $config)
    {
        $c = PricingRules::validate($config);
        $room = RoomType::atProperty($property)->find($id);
        abort_unless($room, 404);
        DB::transaction(function () use ($property, $room, $id, $c) {
            ResourcePool::atProperty($property)->where('id', $room->resource_pool_id)->lockForUpdate()->first();
            RoomType::atProperty($property)->where('id', $id)->update(['pricing_config' => json_encode($c), 'updated_at' => now()]);
            Pricing::rebuild(RoomType::atProperty($property)->find($id));
        });

        return ['ok' => true];
    }

    /**
     * Resolve cancellation cutoffs for the selected check-in.
     */

    public function timeline(Property $property, string $id, array $v)
    {
        $room = RoomType::atProperty($property)->find($id);
        abort_unless($room, 404);
        $c = Pricing::config($room);
        $rate = DailyRate::atProperty($property)->where('room_type_id', $id)->where('night', $v['check_in'])->first() ?? (object) Pricing::computed($room, $v['check_in']);
        $policy = CancellationPolicy::atProperty($property)->find($rate->cancellation_policy_id);
        $rev = PolicyRevision::atProperty($property)->find($policy->active_revision_id);

        return ['policy_name' => $policy->name,
            'now_local' => Booking::clock()->setTimezone(Cancellation::TIMEZONE)->format('Y-m-d H:i T'),
            'check_in_time' => $c['check_in_time'],
            'cancellation' => Cancellation::evaluate(json_decode($rev->rules, true), $v['check_in'], Booking::clock(), null, $c['check_in_time'])];
    }
}
