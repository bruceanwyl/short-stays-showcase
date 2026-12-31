<?php

namespace Database\Seeders;

use App\Domain\Pricing;
use App\Models\CancellationPolicy;
use App\Models\Permission;
use App\Models\PolicyRevision;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\ResourcePool;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed both hotels without replacing existing listings or staff assignments.
     */

    public function run(): void
    {
        $property = Property::where('slug', 'alder-and-tide')->firstOrFail();
        $now = now();
        $permissions = config('booking.capabilities');
        foreach ($permissions as $p) {
            Permission::findOrCreate($p, 'web');
        }
        foreach (['administrator' => $permissions, 'manager' => array_slice($permissions, 1), 'receptionist' => ['reservations.view', 'reservations.cancel']] as $role => $allow) {
            $r = Role::findOrCreate($role, 'web');
            $r->syncPermissions($allow);
            $u = User::firstOrCreate(['email' => $role.'@alder.example'], ['name' => ucfirst($role), 'password' => Hash::make(config('booking.demo_password'))]);
            if ($u->wasRecentlyCreated) {
                $u->syncRoles([$r]);
                $u->properties()->attach($property);
            }
        }
        Role::findOrCreate('super-admin', 'web');
        $master = User::firstOrCreate(['email' => 'master@alder.example'], ['name' => 'Morgan Reed', 'password' => Hash::make(config('booking.demo_password'))]);
        if ($master->wasRecentlyCreated) {
            $master->assignRole('super-admin');
        }
        DB::transaction(fn () => $this->juniper());
        if ($property->pools()->exists()) {
            return;
        }
        DB::transaction(function () use ($property, $now) {
            $pool = ResourcePool::create(['property_id' => $property->id, 'name' => 'Garden wing • 2 physical suites', 'capacity' => 2, 'created_at' => $now, 'updated_at' => $now])->id;
            $policies = [];
            foreach (['Standard Flexible' => ['tiers' => [['days' => 30, 'refund_bps' => 10000], ['days' => 14, 'refund_bps' => 5000], ['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 24, 'grace_threshold_hours' => 72],
                'Strict Non-Refundable' => ['tiers' => [['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 24, 'grace_threshold_hours' => 72]] as $name => $rules) {
                $p = CancellationPolicy::create(['property_id' => $property->id, 'name' => $name, 'created_at' => $now, 'updated_at' => $now])->id;
                $rev = PolicyRevision::create(['cancellation_policy_id' => $p, 'rules' => json_encode($rules), 'created_at' => $now])->id;
                CancellationPolicy::query()->where('id', $p)->update(['active_revision_id' => $rev]);
                $policies[] = $p;
            }
            foreach ([['Garden Suite', 'garden-suite', 'A light-filled private suite with a shaded terrace.', 1, 18900], ['Entire Garden Wing', 'garden-wing', 'Two adjoining suites, sharing the same physical inventory.', 2, 34900]] as [$name,$slug,$description,$tokens,$rate]) {
                $room = RoomType::create(['resource_pool_id' => $pool, 'cancellation_policy_id' => $policies[0], 'name' => $name, 'slug' => $slug, 'description' => $description, 'tokens_required' => $tokens, 'base_nightly_cents' => $rate, 'min_stay' => 1, 'created_at' => $now, 'updated_at' => $now])->id;
                foreach ([['Flexible stay', 0, null, 1], ['Advance saver', 1500, $policies[1], 1], ['Unwind longer', 1000, null, 4]] as [$plan,$discount,$policy,$min]) {
                    RatePlan::create(['room_type_id' => $room, 'name' => $plan, 'discount_basis_points' => $discount, 'cancellation_policy_id' => $policy, 'minimum_nights' => $min, 'created_at' => $now, 'updated_at' => $now]);
                }
                $row = RoomType::query()->find($room);
                $config = Pricing::demoExamples($row, Pricing::defaults($row));
                $config['amenities'] = ['Wi-Fi', 'Air conditioning', 'Private terrace', 'Pool'];
                $config['sleeping_spaces'] = array_map(fn ($i) => ['name' => 'Bedroom '.$i, 'beds' => [['type' => 'king', 'quantity' => 1]]], range(1, $tokens));
                RoomType::query()->where('id', $room)->update(['pricing_config' => json_encode($config)]);
                Pricing::rebuild(RoomType::query()->find($room));
            }
        });
    }

    private function juniper(): void
    {
        $property = Property::firstOrCreate(['slug' => 'juniper-house'], ['name' => 'Juniper House', 'description' => 'A quiet hilltop hideaway among the pines of Juniper Ridge.']);
        $manager = User::firstOrCreate(['email' => 'manager@juniper.example'], ['name' => 'Rowan Vale', 'password' => Hash::make(config('booking.demo_password'))]);
        if ($manager->wasRecentlyCreated) {
            $manager->assignRole('manager');
            $property->staff()->attach($manager);
        }
        if (! $property->wasRecentlyCreated) {
            return;
        }
        $pool = $property->pools()->create(['name' => 'Pine loft', 'capacity' => 1]);
        $policy = $property->policies()->create(['name' => 'Mountain flexible']);
        $revision = PolicyRevision::create(['cancellation_policy_id' => $policy->id, 'created_at' => now(), 'rules' => json_encode(['tiers' => [['days' => 7, 'refund_bps' => 10000], ['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 12, 'grace_threshold_hours' => 48])]);
        $policy->update(['active_revision_id' => $revision->id]);
        $room = RoomType::create(['resource_pool_id' => $pool->id, 'cancellation_policy_id' => $policy->id, 'name' => 'Pine Loft', 'slug' => 'pine-loft', 'description' => 'A timber loft with a reading nook and panoramic forest views.', 'tokens_required' => 1, 'base_nightly_cents' => 14700, 'min_stay' => 1, 'published' => true]);
        $room->plans()->create(['name' => 'Woodland retreat', 'minimum_nights' => 1, 'discount_basis_points' => 0]);
        $config = array_replace(Pricing::defaults($room), ['address' => '8 Fictional Pine Trail', 'locality' => 'Juniper Ridge, Thailand (fictional)', 'dow' => [], 'amenities' => ['Wi-Fi', 'Private terrace'], 'sleeping_spaces' => [['name' => 'Loft', 'beds' => [['type' => 'queen', 'quantity' => 1]]]]]);
        $room->update(['pricing_config' => json_encode($config)]);
        Pricing::rebuild($room->refresh());
    }
}
