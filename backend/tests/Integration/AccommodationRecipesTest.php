<?php

use App\Domain\Booking;
use App\Domain\Pricing;
use App\Domain\PricingRules;
use App\Domain\Quotation;
use App\Models\CancellationPolicy;
use App\Models\MaintenanceBlock;
use App\Models\PolicyRevision;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

it('verifies AccommodationRecipes', function () {
    $suite = RoomType::where('slug', 'garden-suite')->firstOrFail()->id;
    $wing = RoomType::where('slug', 'garden-wing')->firstOrFail()->id;
    $property = Property::where('slug', 'alder-and-tide')->firstOrFail();
    $verify = fn ($ok, $message) => $this->assertTrue((bool) $ok, $message);

    $now = Booking::clock();
    $base = CarbonImmutable::now('Asia/Bangkok')->addDays(40)->next(CarbonImmutable::THURSDAY);
    $d = fn (int $i) => $base->addDays($i)->toDateString();
    $pool = ResourcePool::create(['property_id' => $property->id, 'name' => 'UAT fictional terrace pool', 'capacity' => 2, 'created_at' => $now, 'updated_at' => $now])->id;
    $policies = [];
    foreach (['UAT Flexible' => ['tiers' => [['days' => 30, 'refund_bps' => 10000], ['days' => 14, 'refund_bps' => 5000], ['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 24, 'grace_threshold_hours' => 72], 'UAT Strict' => ['tiers' => [['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 24, 'grace_threshold_hours' => 72]] as $name => $rules) {
        $id = CancellationPolicy::create(['property_id' => $property->id, 'name' => $name, 'created_at' => $now, 'updated_at' => $now])->id;
        $rev = PolicyRevision::create(['cancellation_policy_id' => $id, 'rules' => json_encode($rules), 'created_at' => $now])->id;
        DB::table('cancellation_policies')->where('id', $id)->update(['active_revision_id' => $rev]);
        $policies[] = $id;
    }
    $rooms = [];
    $plans = [];
    foreach ([1, 2, 1] as $i => $tokens) {
        $id = RoomType::create(['resource_pool_id' => $pool, 'cancellation_policy_id' => $policies[0], 'name' => 'Terrace fixture '.($i + 1), 'slug' => 'uat-terrace-'.$i, 'description' => 'Synthetic test only', 'tokens_required' => $tokens, 'base_nightly_cents' => 18000, 'min_stay' => 1, 'max_stay' => 30, 'created_at' => $now, 'updated_at' => $now])->id;
        $rooms[] = $id;
        $plans[] = RatePlan::create(['room_type_id' => $id, 'name' => 'Base rate', 'minimum_nights' => 1, 'created_at' => $now, 'updated_at' => $now])->id;
    }
    $c = Pricing::defaults(DB::table('room_types')->find($rooms[0]));
    $c['dow'] = [];
    $c['seasons'] = [];
    $c['deposit_mode'] = 'none';
    $c['max_guests'] = 4;
    $c['extra_guest_cents'] = 2000;
    $saveConfig = function (string $room, array $config): void {
        PricingRules::validate($config);
        DB::table('room_types')->where('id', $room)->update(['pricing_config' => json_encode($config)]);
        Pricing::rebuild(DB::table('room_types')->find($room));
    };
    foreach ($rooms as $id) {
        $saveConfig($id, $c);
    }
    $id = $rooms[0];
    $plan = $plans[0];
    $quote = fn (int $a, int $b, int $guests = 2, array $addons = []) => Quotation::offers($id, $d($a), $d($b), $now, $guests, $addons);
    $cal = fn (int $a, int $b) => Booking::calendar($id, $d($a), $d($b), $now)['days'];
    $rate = fn ($i) => $cal($i, $i)[0]['price_cents'];
    $adjust = fn (array $days, string $type, int $value, array $extra = []) => ['days' => $days, 'type' => $type, 'value' => $value, 'extra_type' => 'value_up', 'extra_value' => 0, ...$extra];
    $baseConfig = $c;
    $verify($rate(0) === 18000 && $rate(2) === 18000 && $quote(0, 1)['offers'][0]['total_cents'] === 18000, '001 flat nightly rates, calendar and quote agree');
    $verify($quote(0, 1, 3)['offers'][0]['total_cents'] === 20000, '001 extra guest fee on baseline');
    $c['dow'] = [$adjust([5], 'percentage_up', 700), $adjust([6, 7], 'value_up', 3000)];
    $saveConfig($id, $c);
    $verify($rate(0) === 18000 && $rate(1) === 19300 && $rate(2) === 21000 && $rate(3) === 21000 && $quote(0, 4)['offers'][0]['total_cents'] === 79300, '002 Friday and weekend materialised whole-dollar pricing, four-night sum');
    $season = fn (string $name, int $a, int $b, int $value, array $extra = []) => $adjust(range(1, 7), 'fixed', $value, ['name' => $name, 'start' => $d($a), 'end' => $d($b), ...$extra]);
    $c['seasons'] = [$season('Festival', 0, 3, 24000, ['extra_type' => 'percentage_up', 'extra_value' => 2300])];
    $saveConfig($id, $c);
    $verify($rate(0) === 24000 && $rate(1) === 25700 && $rate(2) === 27000 && $rate(7) === 18000, '003 relative DOW layers on absolute seasonal price');
    $c['dow'] = [];
    $c['seasons'] = [$season('Wide', 0, 4, 15000), $season('Narrow', 2, 6, 30000)];
    $saveConfig($id, $c);
    $verify($rate(2) === 15000 && $rate(5) === 30000, '004 top season wins overlap');
    $c['seasons'] = array_reverse($c['seasons']);
    $saveConfig($id, $c);
    $verify($rate(2) === 30000, '004 reordering deterministically changes overlap rate');
    $c['seasons'] = [$season('Tuesday special', 0, 8, 13000, ['days' => [2]])];
    $saveConfig($id, $c);
    $verify($rate(5) === 13000 && $rate(4) === 18000, '005 season applies only configured weekday');
    $c['overrides'] = [['date' => $d(0), 'cents' => 77700]];
    $saveConfig($id, $c);
    $c['dow'] = [$adjust([4, 5], 'percentage_up', 700)];
    $saveConfig($id, $c);
    $verify($rate(0) === 77700 && $rate(1) === 19300, '006 manual override preserved while adjacent recomputes');
    $c['overrides'] = [];
    $saveConfig($id, $c);
    $verify($rate(0) === 19300, '006 removing override restores computed price');
    $c = $baseConfig;
    $c['seasons'] = [$season('Festival', 0, 3, 24000, ['extra_type' => 'value_up', 'extra_value' => 1000])];
    $saveConfig($id, $c);
    $verify($quote(0, 1, 3)['offers'][0]['total_cents'] === 27000 && $quote(4, 5, 3)['offers'][0]['total_cents'] === 20000, '008 extra-guest stream season adjustment');
    $c['basis'] = 'per_guest';
    $saveConfig($id, $c);
    $verify($quote(4, 5, 3)['offers'][0]['total_cents'] === 54000 && $quote(4, 5, 3)['offers'][0]['extra_guest_cents'] === 0, '009 per-guest basis bypasses extra-guest stream');
    $c = $baseConfig;
    $saveConfig($id, $c);
    $closure = fn (int $a, int $b, int $tokens) => MaintenanceBlock::create(['resource_pool_id' => $pool, 'start_date' => $d($a), 'end_date' => $d($b), 'tokens' => $tokens, 'reason' => 'Synthetic closure', 'created_at' => $now, 'updated_at' => $now])->id;
    $b1 = $closure(0, 2, 1);
    $b2 = $closure(1, 3, 1);
    $verify($cal(0, 2)[0]['available_units'] === 1 && $cal(0, 2)[1]['available_units'] === 0 && $cal(0, 2)[1]['blocked_tokens'] === 2, '010 overlapping closure tokens aggregate');
    $verify(Booking::calendar($rooms[1], $d(1), $d(1), $now)['days'][0]['available_units'] === 0, '016 maintenance shared across listing pool');
    DB::table('maintenance_blocks')->whereIn('id', [$b1, $b2])->delete();
    $verify($cal(1, 1)[0]['available_units'] === 2, '010/016 closure removal restores both tokens');
    $hold = fn (string $r, string $p, int $a, int $b) => Booking::hold($r, $p, $d($a), $d($b), null, null);
    $h = $hold($id, $plan, 0, 1);
    $verify(Quotation::offers($rooms[1], $d(0), $d(1), $now)['available'] === 0 && Quotation::offers($rooms[2], $d(0), $d(1), $now)['available'] === 1, '014 mixed token requirements reflect same held inventory');
    Booking::transition(Booking::byToken($h['guest_token']), 'confirm');
    Pricing::rebuild(DB::table('room_types')->find($rooms[1]));
    $verify(Booking::calendar($rooms[1], $d(0), $d(0), $now)['days'][0]['confirmed_tokens'] === 1, '011 confirmed tokens survive reindex of other listing');
    $h2 = $hold($rooms[2], $plans[2], 0, 1);
    $verify(Quotation::offers($id, $d(0), $d(1), $now)['available'] === 0, '013 shared depletion by confirmed plus held');
    Booking::transition(Booking::byToken($h2['guest_token']), 'confirm');
    $verify(Quotation::offers($id, $d(0), $d(1), $now)['available'] === 0, '013 commit preserves shared depletion');
    Booking::transition(Booking::byToken($h['guest_token']), 'cancel');
    Booking::transition(Booking::byToken($h2['guest_token']), 'cancel');
    DB::table('room_types')->where('id', $id)->update(['min_stay' => 2, 'max_stay' => 5]);
    $c['seasons'] = [$season('Long stay', 2, 4, 24000, ['min_stay' => 3])];
    $saveConfig($id, $c);
    foreach ([[0, 1], [4, 6], [0, 6]] as [$a,$b]) {
        try {
            $quote($a, $b);
            $verify(false, 'LOS should reject');
        } catch (ValidationException) {
            $verify(true, '012 server rejects invalid arrival LOS');
        }
    }
    $verify($quote(1, 3)['nights'] === 2 && $quote(4, 7)['nights'] === 3, '012 arrival-only minimum across season boundaries');
    DB::table('room_types')->where('id', $id)->update(['min_stay' => 1, 'max_stay' => 30]);
    $c = $baseConfig;
    $saveConfig($id, $c);
    $h = $hold($rooms[1], $plans[1], 0, 1);
    $verify($quote(0, 1)['available'] === 0, '015 hold exhausts both tokens');
    DB::table('reservations')->where('id', $h['id'])->update(['expires_at' => $now->subSecond()]);
    $verify($quote(0, 1)['available'] === 2, '015 expiry restores tokens without cleanup');
    $h = $hold($rooms[1], $plans[1], 0, 1);
    Booking::transition(Booking::byToken($h['guest_token']), 'cancel');
    $verify($quote(0, 1)['available'] === 2, '017 explicit edit/release restores capacity immediately');
    $deal = RatePlan::create(['room_type_id' => $id, 'name' => 'Early long stay', 'minimum_nights' => 7, 'minimum_lead_days' => 14, 'discount_basis_points' => 1000, 'cancellation_policy_id' => $policies[1], 'created_at' => $now, 'updated_at' => $now])->id;
    $verify(count($quote(0, 6)['offers']) === 1 && count($quote(0, 7)['offers']) === 2, '020 length eligibility does not suppress base plan');
    $near = CarbonImmutable::now('Asia/Bangkok')->addDays(5);
    $verify(count(Quotation::offers($id, $near->toDateString(), $near->addDays(7)->toDateString(), $now)['offers']) === 1, '020 lead-time gate');
    DB::table('rate_plans')->where('id', $deal)->update(['minimum_nights' => 1, 'minimum_lead_days' => 0, 'adjustment_type' => 'value_down', 'adjustment_value' => 5000]);
    $verify($quote(0, 2)['offers'][1]['total_cents'] === 31000, '021 value down applies once to stay');
    DB::table('rate_plans')->where('id', $deal)->update(['adjustment_type' => 'fixed', 'adjustment_value' => 15000]);
    $verify($quote(0, 2)['offers'][1]['total_cents'] === 30000, '021 fixed plan per night');
    DB::table('rate_plans')->where('id', $deal)->update(['adjustment_type' => 'percentage_down', 'adjustment_value' => 1000]);
    $verify($quote(0, 2)['offers'][1]['total_cents'] === 32400, '021 percent of accommodation total');
    $verify($quote(0, 2, 4)['offers'][0]['total_cents'] === 44000, '022 per-room two extra guests over two nights');
    $c['basis'] = 'per_guest';
    $saveConfig($id, $c);
    $verify($quote(0, 2, 2)['offers'][0]['total_cents'] === 72000 && $quote(0, 2, 3)['offers'][0]['total_cents'] === 108000, '023 per-guest two-night totals');
    try {
        $quote(0, 2, 5);
        $verify(false, 'guest overflow');
    } catch (ValidationException) {
        $verify(true, '024 finite guest maximum enforced by server');
    }
    $c = $baseConfig;
    $addon = fn (string $id, string $type, int $value, bool $mandatory, bool $atProperty = false) => ['id' => $id, 'name' => ucfirst($id), 'type' => $type, 'value' => $value, 'mandatory' => $mandatory, 'pay_at_property' => $atProperty];
    $c['addons'] = [$addon('cleaning', 'per_stay', 3000, true), $addon('massage', 'per_person', 2000, false)];
    $saveConfig($id, $c);
    $verify($quote(0, 1)['offers'][0]['total_cents'] === 21000 && $quote(0, 1, 2, ['massage'])['offers'][0]['total_cents'] === 25000, '025 mandatory vs optional fees');
    $c['addons'] = [$addon('cleaning', 'per_stay', 2500, true), $addon('resort', 'per_night', 500, true), $addon('breakfast', 'per_person_night', 1000, false), $addon('service', 'percentage', 500, false)];
    $saveConfig($id, $c);
    $verify($quote(0, 2)['offers'][0]['total_cents'] === 39500 && $quote(0, 2, 2, ['breakfast', 'service'])['offers'][0]['total_cents'] === 45300, '026 per-stay, night, person-night and percentage fee math');
    $c['addons'] = [$addon('cleaning', 'per_stay', 3000, true), $addon('parking', 'per_stay', 2500, true, true)];
    $saveConfig($id, $c);
    $o = $quote(0, 1)['offers'][0];
    $verify($o['total_cents'] === 21000 && $o['stay_cents'] === 23500, '027 pay-at-property excluded from due now');
    $c['addons'] = [];
    $c['deposit_mode'] = 'offline';
    $c['deposit_cents'] = 50000;
    $saveConfig($id, $c);
    $o = $quote(0, 3)['offers'][0];
    $verify($o['total_cents'] === 54000 && $o['charges']['offline_deposit'] === 50000, '028 offline deposit note excluded from totals');
    $c['deposit_mode'] = 'charge_and_refund';
    $saveConfig($id, $c);
    $o = $quote(0, 3)['offers'][0];
    $verify($o['total_cents'] === 104000 && $o['stay_cents'] === 54000 && $o['charges']['deposit'] === 50000, '028 refundable liability included only in due now');
    $c['redact_address'] = true;
    $saveConfig($id, $c);
    $verify(Pricing::location(DB::table('room_types')->find($id))['street_address'] === null && Pricing::location(DB::table('room_types')->find($rooms[1]))['street_address'] !== null, '031 listing-scoped redaction');
    $c = $baseConfig;
    $c['seasons'] = [$season('Strict days', 2, 4, 24000, ['policy_id' => $policies[1]])];
    $saveConfig($id, $c);
    $verify($quote(1, 3)['offers'][0]['policy_id'] === $policies[0] && $quote(2, 3)['offers'][0]['policy_id'] === $policies[1] && $quote(4, 5)['offers'][0]['policy_id'] === $policies[1] && $quote(5, 6)['offers'][0]['policy_id'] === $policies[0], '043 cancellation selected from arrival night, inclusive season end');
});
