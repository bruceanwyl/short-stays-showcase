<?php

namespace App\Application;

use App\Domain\Booking;
use App\Domain\Cancellation;
use App\Domain\Pricing;
use App\Models\CancellationPolicy;
use App\Models\MaintenanceBlock;
use App\Models\PolicyRevision;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Carbon\CarbonImmutable;

/**
 * Coordinate property operations for dashboard.
 */

final class Dashboard
{
    /**
     * Assemble property inventory, commercial terms and recent booking history.
     */

    public function overview(Property $property)
    {
        $start = CarbonImmutable::now(Cancellation::TIMEZONE)->toDateString();
        $nights = array_map(fn ($i) => CarbonImmutable::parse($start)->addDays($i)->toDateString(), range(0, 13));
        $pools = ResourcePool::atProperty($property)->get()->map(fn ($p) => [...$p->toArray(),
            'calendar' => Booking::capacity($p->id, $nights, Booking::clock())]);
        $policies = CancellationPolicy::atProperty($property)->get()->map(function ($p) use ($property) {
            $revision = PolicyRevision::atProperty($property)->find($p->active_revision_id);

            return [...$p->toArray(),
                'rules' => json_decode($revision->rules, true),
                'revisions' => PolicyRevision::atProperty($property)->where('cancellation_policy_id', $p->id)->count()];
        });

        return ['pools' => $pools,
            'rooms' => RoomType::atProperty($property)->get()->map(fn ($r) => [...$r->toArray(),
                'pricing_config' => Pricing::config($r)]),
            'maintenance' => MaintenanceBlock::atProperty($property)->orderBy('start_date')->get(),
            'rate_plans' => RatePlan::atProperty($property)->get(),
            'policies' => $policies,
            'reservations' => Reservation::atProperty($property)->orderByDesc('created_at')->limit(100)->get()->map(fn ($r) => Booking::state($r, Booking::clock()))];
    }
}
