<?php

use App\Models\Property;
use App\Models\Reservation;
use App\Models\RoomType;
use App\Models\User;
use App\Policies\RoomTypePolicy;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

it('authorizes each manager through the same role and the actual pool owner', function () {
    $a = User::whereEmail('manager@alder.example')->firstOrFail();
    $b = User::whereEmail('manager@juniper.example')->firstOrFail();
    $suite = RoomType::whereSlug('garden-suite')->firstOrFail();
    $loft = RoomType::whereSlug('pine-loft')->firstOrFail();
    expect(Gate::getPolicyFor($suite))->toBeInstanceOf(RoomTypePolicy::class);
    expect($a->roles->modelKeys())->toBe($b->roles->modelKeys());
    $paths = '/api/admin/properties/';
    $this->getJson($paths.'alder-and-tide/overview')->assertUnauthorized()->assertJsonStructure(['message']);
    foreach ([[$a, $suite, $loft], [$b, $loft, $suite]] as [$user,$room,$foreign]) {
        Sanctum::actingAs($user);
        $slug = $room->pool->property->slug;
        $base = $paths.$slug;
        expect($user->can('update', $room))->toBeTrue()->and($user->can('update', $foreign))->toBeFalse();
        $this->getJson('/api/admin/me')->assertJsonCount(1, 'properties')->assertJsonPath('properties.0.slug', $slug);
        $this->patchJson("$base/rooms/$room->id/publication", ['published' => true])->assertOk();
        $this->patchJson("$base/rooms/$foreign->id/publication", ['published' => false])->assertForbidden()->assertExactJson(['message' => 'Forbidden.']);
        $this->patchJson($paths.$foreign->pool->property->slug."/rooms/$foreign->id/publication", ['published' => false])->assertForbidden();
        $this->getJson("$base/overview")->assertOk()->assertJsonFragment(['id' => $room->id])->assertDontSee($foreign->id)->assertDontSee($foreign->resource_pool_id)->assertDontSee($foreign->cancellation_policy_id);
        $this->getJson("/api/properties/$slug/rooms")->assertOk()->assertDontSee($foreign->id)->assertDontSee('pricing_config');
        $this->getJson("$base/rooms/$foreign->id/calendar")->assertForbidden();
        $this->getJson("$base/reservations/inventory-schedule?start_date=2027-04-01&end_date=2027-04-10")->assertOk()->assertDontSee($foreign->id);
        $this->getJson("$base/users")->assertForbidden();
        foreach ([['copy_from' => $foreign->id], ['resource_pool_id' => $foreign->resource_pool_id], ['cancellation_policy_id' => $foreign->cancellation_policy_id], ['pricing_config' => ['seasons' => [['policy_id' => $foreign->cancellation_policy_id]]]]] as $body) {
            $this->postJson("$base/rooms", $body)->assertForbidden();
        }
        $this->patchJson("$base/rooms/$room->id/pricing", ['dow' => [['policy_id' => $foreign->cancellation_policy_id]]])->assertForbidden();
        $this->postJson("$base/rate-plans", ['room_type_id' => $foreign->id])->assertForbidden();
        $this->patchJson("$base/rate-plans/".$foreign->plans()->first()->id, [])->assertForbidden();
        $this->postJson("$base/maintenance", ['resource_pool_id' => $foreign->resource_pool_id])->assertForbidden();
    }
});
it('limits role changes and derives the implicit master session through Gate', function () {
    $admin = User::whereEmail('administrator@alder.example')->firstOrFail();
    $a = User::whereEmail('manager@alder.example')->firstOrFail();
    $b = User::whereEmail('manager@juniper.example')->firstOrFail();
    $master = User::whereEmail('master@alder.example')->firstOrFail();
    $url = '/api/admin/properties/alder-and-tide/users';
    Sanctum::actingAs($admin);
    $this->patchJson($url.'/'.strtoupper($admin->id), ['role' => 'manager'])->assertConflict();
    $this->getJson($url)->assertOk()->assertDontSee($b->email);
    $this->patchJson("$url/$a->id", ['role' => 'super-admin'])->assertForbidden();
    $this->patchJson("$url/$b->id", ['role' => 'administrator'])->assertForbidden();
    expect($master->permissions)->toBeEmpty()->and($master->roles->first()->permissions)->toBeEmpty();
    Sanctum::actingAs($master);
    $this->getJson('/api/admin/me')->assertOk()->assertJsonCount(2, 'properties')->assertJsonPath('permissions', config('booking.capabilities'));
    foreach (Property::all() as $property) {
        $room = $property->rooms()->where('published', true)->first();
        $base = "/api/admin/properties/$property->slug";
        $this->getJson("$base/overview")->assertOk();
        $this->patchJson("$base/rooms/$room->id/publication", ['published' => true])->assertOk();
        $this->patchJson("$base/rooms/$room->id/details", ['name' => 'Invalid', 'description' => 'Invalid', 'tokens_required' => 50, 'cancellation_policy_id' => $room->cancellation_policy_id])->assertUnprocessable()->assertJsonStructure(['message']);
    }
    $this->patchJson("$url/$a->id", ['role' => 'super-admin'])->assertOk();
    expect($a->fresh()->can('master.manage'))->toBeTrue();
    $this->patchJson("$url/$a->id", ['role' => 'manager'])->assertOk();
});
it('keeps a real guest capability on one property and outside Sanctum', function () {
    $base = '/api/properties/juniper-house';
    $loft = RoomType::whereSlug('pine-loft')->firstOrFail();
    $in = now()->addDays(23)->toDateString();
    $out = now()->addDays(26)->toDateString();
    $query = ['room_id' => $loft->id, 'check_in' => $in, 'check_out' => $out];
    $offer = $this->getJson("$base/quote?".http_build_query($query))->assertOk()->json('offers.0');
    $payload = $query + ['rate_plan_id' => $offer['id'], 'revision_id' => $offer['revision_id'], 'total_cents' => $offer['total_cents']];
    $hold = $this->postJson("$base/holds", $payload)->assertCreated()->json();
    $this->postJson("$base/holds", $payload)->assertConflict();
    $this->withToken($hold['guest_token'])->getJson('/api/admin/me')->assertUnauthorized();
    $this->getJson('/api/properties/alder-and-tide/reservation')->assertNotFound();
    $this->getJson("$base/reservation")->assertOk();
    $this->postJson("$base/reservation/confirm")->assertOk();
    $this->postJson("$base/reservation/confirm")->assertOk();
    $login = $this->postJson('/api/login', ['email' => 'manager@alder.example', 'password' => config('booking.demo_password')])->assertOk()->json();
    $this->withToken($login['token'])->getJson('/api/admin/properties/alder-and-tide/overview')->assertOk()->assertDontSee($hold['reference']);
    $this->postJson('/api/admin/properties/alder-and-tide/reservations/'.$hold['id'].'/cancel')->assertForbidden();
});

it('keeps master operations subject to expiry, capacity, property context and frozen refunds', function () {
    $master = User::whereEmail('master@alder.example')->firstOrFail();
    Sanctum::actingAs($master);
    $loft = RoomType::whereSlug('pine-loft')->firstOrFail();
    $admin = '/api/admin/properties/juniper-house';
    $alder = '/api/admin/properties/alder-and-tide';
    $in = now()->addDays(90)->toDateString();
    $out = now()->addDays(92)->toDateString();
    $guest = '/api/properties/juniper-house';
    $dates = ['room_id' => $loft->id, 'check_in' => $in, 'check_out' => $out];
    $offer = $this->getJson($guest.'/quote?'.http_build_query($dates))->assertOk()->json('offers.0');
    $body = $dates + ['rate_plan_id' => $offer['id'], 'revision_id' => $offer['revision_id'], 'total_cents' => $offer['total_cents']];
    $hold = $this->postJson($guest.'/holds', $body)->assertCreated()->json();
    $this->postJson($guest.'/holds', $body)->assertConflict();
    $this->patchJson($alder.'/rooms/'.$loft->id.'/publication', ['published' => false])->assertForbidden();
    $this->postJson($admin.'/maintenance', ['resource_pool_id' => $loft->resource_pool_id, 'tokens' => 1, 'start_date' => $in, 'end_date' => $out, 'reason' => 'Maintenance'])->assertConflict();
    $suffix = '/reservations/schedule?start_date='.$in.'&end_date='.$out;
    $this->getJson($admin.$suffix)->assertOk()->assertJsonFragment(['reference' => $hold['reference']]);
    $this->getJson($alder.$suffix)->assertOk()->assertDontSee($hold['reference']);
    Reservation::whereKey($hold['id'])->update(['expires_at' => now()->subMinute()]);
    $this->postJson($admin.'/reservations/'.$hold['id'].'/cancel')->assertConflict();
    $this->withToken($hold['guest_token'])->postJson($guest.'/reservation/confirm')->assertConflict();
    $new = $this->postJson($guest.'/holds', $body)->assertCreated()->json();
    $confirmed = $this->withToken($new['guest_token'])->postJson($guest.'/reservation/confirm')->assertOk()->json();
    $this->patchJson($admin.'/policies/'.$loft->cancellation_policy_id, ['name' => 'Updated terms', 'rules' => ['tiers' => [['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 0, 'grace_threshold_hours' => 0]])->assertOk();
    $this->postJson($admin.'/reservations/'.$new['id'].'/cancel')->assertOk()->assertJsonPath('policy_revision_id', $offer['revision_id'])->assertJsonPath('refund_cents', $confirmed['preview_refund_cents']);
});
