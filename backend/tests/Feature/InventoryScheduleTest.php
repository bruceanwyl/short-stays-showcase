<?php

use App\Domain\Booking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

it('DirectBookingsAndSharedCapacityAreDistinct', function () {
    Sanctum::actingAs(User::where('email', 'manager@alder.example')->firstOrFail());
    $pool = $this->postJson('/api/admin/properties/alder-and-tide/pools', ['name' => 'Projection pool', 'capacity' => 2])->assertOk()->json('id');
    $policy = DB::table('cancellation_policies')->where('name', 'Standard Flexible')->first()->id;
    $make = function ($name, $tokens) use ($pool, $policy) {
        $id = $this->postJson('/api/admin/properties/alder-and-tide/rooms', ['name' => $name, 'description' => 'Synthetic projection fixture', 'resource_pool_id' => $pool, 'capacity' => 2, 'tokens_required' => $tokens, 'base_nightly_cents' => 12000, 'basis' => 'per_room', 'cancellation_policy_id' => $policy])->assertOk()->json('id');
        $this->patchJson("/api/admin/properties/alder-and-tide/rooms/$id/publication", ['published' => true])->assertOk();

        return [$id, DB::table('rate_plans')->where('room_type_id', $id)->value('id')];
    };
    [$suite,$suitePlan] = $make('Projection suite', 1);
    [$wing,$wingPlan] = $make('Projection wing', 2);
    $d = fn ($n) => CarbonImmutable::now('Asia/Bangkok')->addDays(8 + $n)->toDateString();
    $url = '/api/admin/properties/alder-and-tide/reservations/inventory-schedule?'.http_build_query(['start_date' => $d(0), 'end_date' => $d(9)]);
    $read = function () use ($url, $pool) {
        $groups = $this->getJson($url)->assertOk()->json('pools');

        return collect($groups)->firstWhere('id', $pool);
    };
    $rows = $read()['rows'];
    $this->assertCount(3, $rows);
    $this->assertSame(['Projection suite 1', 'Projection suite 2', 'Projection wing'], array_column($rows, 'label'));
    $this->assertSame(['available', 'available', 'available'], array_map(fn ($r) => $r['days'][0]['status'], $rows));
    $first = Booking::hold($suite, $suitePlan, $d(0), $d(2), null, null);
    Booking::transition(Booking::byToken($first['guest_token']), 'confirm');
    $second = Booking::hold($suite, $suitePlan, $d(0), $d(1), null, null);
    $whole = Booking::hold($wing, $wingPlan, $d(3), $d(5), null, null);
    Booking::transition(Booking::byToken($whole['guest_token']), 'confirm');
    $this->postJson('/api/admin/properties/alder-and-tide/maintenance', ['resource_pool_id' => $pool, 'start_date' => $d(6), 'end_date' => $d(8), 'tokens' => 1, 'reason' => 'Test closure'])->assertOk();
    $late = Booking::hold($suite, $suitePlan, $d(7), $d(8), null, null);
    $group = $read();
    $rows = $group['rows'];
    $statuses = fn ($n) => array_map(fn ($r) => $r['days'][$n]['status'], $rows);
    $this->assertSame(['confirmed', 'held', 'shared'], $statuses(0));
    $this->assertSame($first['reference'], $rows[0]['days'][0]['reservation_reference']);
    $this->assertSame($second['reference'], $rows[1]['days'][0]['reservation_reference']);
    $this->assertNull($rows[2]['days'][0]['reservation_reference']);
    $this->assertSame(['confirmed', 'available', 'shared'], $statuses(1));
    $this->assertSame(['available', 'available', 'available'], $statuses(2));
    $this->assertSame(['shared', 'shared', 'confirmed'], $statuses(3));
    $this->assertSame(['shared', 'shared', 'confirmed'], $statuses(4));
    $this->assertSame($whole['reference'], $rows[2]['days'][3]['reservation_reference']);
    $this->assertNull($rows[0]['days'][3]['reservation_reference']);
    $this->assertNull($rows[1]['days'][3]['reservation_reference']);
    $this->assertSame(['available', 'available', 'available'], $statuses(5));
    $this->assertSame(['available', 'maintenance', 'maintenance'], $statuses(6));
    $this->assertSame(['held', 'maintenance', 'shared_maintenance'], $statuses(7));
    $this->assertSame(0, $group['days'][3]['available']);
    $this->assertSame(1, $group['days'][6]['available']);
    DB::table('reservations')->where('id', $second['id'])->update(['expires_at' => Booking::clock()->subSecond()]);
    Booking::transition(Booking::byToken($whole['guest_token']), 'cancel');
    $rows = $read()['rows'];
    $this->assertSame(['confirmed', 'available', 'shared'], array_map(fn ($r) => $r['days'][0]['status'], $rows));
    $this->assertSame(['available', 'available', 'available'], array_map(fn ($r) => $r['days'][3]['status'], $rows));
    Sanctum::actingAs(User::where('email', 'receptionist@alder.example')->firstOrFail());
    $this->getJson($url)->assertOk();
    $this->getJson('/api/admin/properties/alder-and-tide/reservations/inventory-schedule?'.http_build_query(['start_date' => $d(0), 'end_date' => $d(70)]))->assertUnprocessable();
});
