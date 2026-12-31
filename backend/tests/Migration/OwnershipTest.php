<?php

use App\Domain\Booking;
use App\Models\Property;
use App\Models\RoomType;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('converts the previous schema with active holds, booked contracts and nested policy references', function () {
    $old = collect(glob(database_path('migrations/*.php')))->filter(fn ($file) => basename($file) < '2026_12_29_100000')->values()->all();
    expect(DB::connection()->getDatabaseName())->toBe('stays_test');
    Artisan::call('migrate:fresh', ['--path' => $old, '--realpath' => true, '--force' => true]);
    $pool = DB::table('resource_pools')->insertGetId(['name' => 'Test wing', 'capacity' => 2]);
    $policy = DB::table('cancellation_policies')->insertGetId(['name' => 'Test flexible']);
    $rules = ['tiers' => [['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 24, 'grace_threshold_hours' => 72];
    $rev = DB::table('policy_revisions')->insertGetId(['cancellation_policy_id' => $policy, 'rules' => json_encode($rules), 'created_at' => now()]);
    DB::table('cancellation_policies')->whereId($policy)->update(['active_revision_id' => $rev]);
    $room = DB::table('room_types')->insertGetId(['resource_pool_id' => $pool, 'name' => 'Test room', 'slug' => 'test', 'tokens_required' => 1, 'description' => 'Fixture', 'base_nightly_cents' => 10000, 'cancellation_policy_id' => $policy, 'pricing_config' => json_encode(['seasons' => [['policy_id' => $policy]], 'dow' => [['policy_id' => $policy]]])]);
    $plan = DB::table('rate_plans')->insertGetId(['room_type_id' => $room, 'name' => 'Test']);
    $date = now()->addDays(10)->toDateString();
    $rows = [];
    foreach (['held', 'confirmed'] as $status) {
        $token = Str::random(64);
        $id = (string) Str::uuid();
        DB::table('reservations')->insert(['id' => $id, 'guest_token_hash' => hash('sha256', $token), 'reference' => 'TEST-'.$status, 'resource_pool_id' => $pool, 'room_type_id' => $room, 'rate_plan_id' => $plan, 'cancellation_policy_id' => $policy, 'policy_revision_id' => $rev, 'check_in' => $date, 'check_out' => now()->addDays(12)->toDateString(), 'tokens' => 1, 'total_cents' => 20000, 'policy_snapshot' => json_encode(['name' => 'Test flexible', 'rules' => $rules]), 'quote_snapshot' => json_encode(['room' => 'Test room', 'rate_plan' => 'Test', 'nightly' => []]), 'status' => $status, 'expires_at' => now()->addMinutes(10), 'confirmed_at' => $status === 'confirmed' ? now() : null]);
        $rows[$token] = DB::table('reservations')->find($id);
    }
    Artisan::call('migrate', ['--force' => true]);
    $property = Property::sole();
    $listing = RoomType::sole();
    $config = json_decode($listing->pricing_config, true);
    expect($config['seasons'][0]['policy_id'])->toBe($property->policies()->sole()->id)->and($config['dow'][0]['policy_id'])->toBe($listing->cancellation_policy_id);
    foreach ($rows as $token => $original) {
        $record = Booking::byToken($token, $property);
        foreach (['id', 'guest_token_hash', 'reference', 'check_in', 'check_out', 'total_cents', 'policy_snapshot', 'quote_snapshot', 'status', 'expires_at', 'confirmed_at', 'tokens'] as $field) {
            expect($record->getRawOriginal($field))->toBe($original->$field);
        }
        expect($record->room_type_id)->toBe($listing->id)->and($record->rate_plan_id)->toBe($listing->plans()->sole()->id)->and($record->policy_revision_id)->toBe($property->policies()->sole()->active_revision_id);
    }
    expect(Booking::capacity($listing->resource_pool_id, [$date], Booking::clock())[0]['available'])->toBe(0);
    expect(DB::selectOne("select count(*) as total from information_schema.referential_constraints where constraint_schema=database() and table_name='reservations'")->total)->toBe(5);
});
