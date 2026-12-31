<?php

namespace App\Application;

use App\Domain\Cancellation;
use App\Models\CancellationPolicy;
use App\Models\PolicyRevision;
use App\Models\Property;
use App\Models\ResourcePool;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Coordinate property operations for terms.
 */

final class Terms
{
    /**
     * Create a stable contract and pin its initial rule revision.
     */

    public function createPolicy(Property $property, array $v)
    {
        $rules = Cancellation::validate($v['rules']);

        return DB::transaction(function () use ($property, $v, $rules) {
            $id = CancellationPolicy::create(['property_id' => $property->id,
                'name' => $v['name'],
                'created_at' => now(),
                'updated_at' => now()])->id;
            $rev = PolicyRevision::create(['cancellation_policy_id' => $id, 'rules' => json_encode($rules), 'created_at' => now()])->id;
            CancellationPolicy::atProperty($property)->where('id', $id)->update(['active_revision_id' => $rev]);

            return ['id' => $id, 'revision_id' => $rev];
        });
    }

    /**
     * Append changed rules without modifying historical reservations.
     */

    public function updatePolicy(Property $property, string $id, array $v)
    {
        $rules = Cancellation::validate($v['rules']);

        return DB::transaction(function () use ($property, $id, $v, $rules) {
            // All quote-affecting mutations use the same ordering as holds.
            ResourcePool::atProperty($property)->orderBy('id')->lockForUpdate()->get();
            $policy = CancellationPolicy::atProperty($property)->where('id', $id)->lockForUpdate()->first();
            abort_unless($policy, 404);
            $old = PolicyRevision::atProperty($property)->find($policy->active_revision_id);
            $revision = $policy->active_revision_id;
            if (json_decode($old->rules, true) !== $rules) {
                $revision = PolicyRevision::create(['cancellation_policy_id' => $id,
                    'rules' => json_encode($rules),
                    'created_at' => now()])->id;
            }
            CancellationPolicy::atProperty($property)->where('id', $id)->update(['name' => $v['name'],
                'active_revision_id' => $revision,
                'updated_at' => now()]);

            return ['id' => $id, 'revision_id' => $revision];
        });
    }

    /**
     * Simulate the proposed cancellation terms without persisting them.
     */

    public function preview(Property $property, array $v)
    {
        $rules = Cancellation::validate($v['rules']);

        return Cancellation::evaluate($rules, $v['check_in'], CarbonImmutable::parse($v['at'])->utc(), isset($v['booked_at']) ? CarbonImmutable::parse($v['booked_at'])->utc() : null);
    }
}
