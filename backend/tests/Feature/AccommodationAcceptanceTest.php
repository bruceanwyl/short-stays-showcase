<?php

use App\Domain\Pricing;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

it('DraftPublicationGuestRulesAndPermissions', function () {
    $this->getJson('/api/admin/properties/alder-and-tide/overview')->assertUnauthorized();
    Sanctum::actingAs(User::where('email', 'receptionist@alder.example')->firstOrFail());
    $this->postJson('/api/admin/properties/alder-and-tide/rooms', [])->assertForbidden();
    $this->patchJson('/api/admin/properties/alder-and-tide/rooms/'.DB::table('room_types')->where('slug', 'garden-suite')->value('id').'/pricing', [])->assertForbidden();
    $this->postJson('/api/admin/properties/alder-and-tide/maintenance', [])->assertForbidden();
    Sanctum::actingAs(User::where('email', 'manager@alder.example')->firstOrFail());
    $policy = DB::table('cancellation_policies')->where('name', 'Standard Flexible')->first()->id;
    $id = $this->postJson('/api/admin/properties/alder-and-tide/rooms', ['name' => 'HTTP fixture', 'description' => 'Synthetic acceptance fixture', 'capacity' => 1, 'tokens_required' => 1, 'base_nightly_cents' => 14000, 'cancellation_policy_id' => $policy, 'basis' => 'per_guest'])->assertOk()->json('id');
    $day = CarbonImmutable::now('Asia/Bangkok')->addDays(10);
    $in = $day->toDateString();
    $out = $day->addDay()->toDateString();
    $q = '/api/properties/alder-and-tide/quote?'.http_build_query(['room_id' => $id, 'check_in' => $in, 'check_out' => $out, 'guests' => 2]);
    $this->getJson('/api/properties/alder-and-tide/rooms')->assertOk()->assertJsonMissing(['id' => $id]);
    $this->getJson($q)->assertNotFound();
    $this->getJson('/api/admin/properties/alder-and-tide/rooms/'.$id.'/calendar?start_date='.$in.'&end_date='.$out)->assertOk()->assertJsonPath('days.0.price_cents', 14000);
    $this->patchJson('/api/admin/properties/alder-and-tide/rooms/'.$id.'/publication', ['published' => true])->assertOk();
    $this->getJson('/api/properties/alder-and-tide/rooms')->assertOk()->assertJsonFragment(['id' => $id]);
    $this->getJson($q)->assertOk()->assertJsonPath('offers.0.total_cents', 28000)->assertJsonPath('offers.0.extra_guest_cents', 0);
    $this->getJson('/api/properties/alder-and-tide/quote?'.http_build_query(['room_id' => $id, 'check_in' => $in, 'check_out' => $out, 'guests' => 5]))->assertUnprocessable();
    $c = Pricing::config(DB::table('room_types')->find($id));
    $c['addons'] = [['id' => 'breakfast', 'name' => 'Breakfast', 'type' => 'per_person_night', 'value' => 1000, 'mandatory' => false, 'pay_at_property' => false], ['id' => 'parking', 'name' => 'Parking', 'type' => 'per_stay', 'value' => 2000, 'mandatory' => true, 'pay_at_property' => true]];
    $c['deposit_mode'] = 'charge_and_refund';
    $c['deposit_cents'] = 5000;
    $c['redact_address'] = true;
    $this->patchJson('/api/admin/properties/alder-and-tide/rooms/'.$id.'/pricing', $c)->assertOk();
    $offer = $this->getJson($q.'&addons[]=breakfast')->assertOk()->assertJsonPath('offers.0.total_cents', 35000)->assertJsonPath('offers.0.stay_cents', 32000)->json('offers.0');
    $h = $this->postJson('/api/properties/alder-and-tide/holds', ['room_id' => $id, 'rate_plan_id' => $offer['id'], 'check_in' => $in, 'check_out' => $out, 'guests' => 2, 'addons' => ['breakfast'], 'revision_id' => $offer['revision_id'], 'total_cents' => $offer['total_cents']])->assertCreated()->assertJsonPath('status', 'held')->assertJsonPath('stay_cents', 32000)->assertJsonPath('confirmed_address', null)->json();
    $this->withToken($h['guest_token'])->postJson('/api/properties/alder-and-tide/reservation/confirm')->assertOk()->assertJsonPath('status', 'confirmed')->assertJsonPath('confirmed_address', '12 Fictional Garden Lane, Alder Bay, Thailand (fictional)');
    $this->withToken($h['guest_token'])->postJson('/api/properties/alder-and-tide/reservation/cancel')->assertOk()->assertJsonPath('status', 'cancelled');
    $this->getJson('/api/properties/alder-and-tide/calendar?room_id='.$id.'&start_date='.$in.'&end_date='.$out)->assertOk()->assertJsonPath('location.street_address', null)->assertJsonPath('location.map_display_mode', 'approximate_circle')->assertJsonPath('days.0.available_units', 1);
});
