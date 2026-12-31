<?php

use App\Domain\Booking;
use App\Domain\Quotation;
use App\Models\PolicyRevision;
use App\Models\Property;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

it('verifies Concurrency', function () {
    $suite = RoomType::where('slug', 'garden-suite')->firstOrFail()->id;
    $wing = RoomType::where('slug', 'garden-wing')->firstOrFail()->id;
    $property = Property::where('slug', 'alder-and-tide')->firstOrFail();
    $verify = fn ($ok, $message) => $this->assertTrue((bool) $ok, $message);

    $in = CarbonImmutable::now('Asia/Bangkok')->addDays(25)->toDateString();
    $out = CarbonImmutable::parse($in)->addDays(3)->toDateString();
    $now = Booking::clock();
    $weekend = CarbonImmutable::now('Asia/Bangkok')->next(CarbonImmutable::SATURDAY)->toDateString();
    $weekCal = Booking::calendar($suite, $weekend, CarbonImmutable::parse($weekend)->addDays(8)->toDateString(), $now);
    $verify($weekCal['days'][0]['min_stay'] === 2 && $weekCal['days'][0]['max_stay'] === 7, 'calendar publishes the selected arrival minimum and maximum');
    $verify($weekCal['days'][0]['price_cents'] === 22400 && $weekCal['days'][0]['available_units'] === 2, 'calendar uses materialised nightly price and real pool availability');
    try {
        Quotation::offers($suite, $weekend, CarbonImmutable::parse($weekend)->addDay()->toDateString(), $now);
        $verify(false, 'below minimum accepted');
    } catch (ValidationException) {
        $verify(true, 'server rejects one-night weekend arrival');
    }
    try {
        Quotation::offers($suite, $weekend, CarbonImmutable::parse($weekend)->addDays(8)->toDateString(), $now);
        $verify(false, 'above maximum accepted');
    } catch (ValidationException) {
        $verify(true, 'server rejects stay above arrival maximum');
    }
    $verify(Quotation::offers($suite, $weekend, CarbonImmutable::parse($weekend)->addDays(2)->toDateString(), $now)['nights'] === 2, 'valid minimum boundary is accepted');
    $verify(Quotation::offers($suite, $weekend, CarbonImmutable::parse($weekend)->addDays(7)->toDateString(), $now)['nights'] === 7, 'valid maximum boundary is accepted');
    $seasonStart = CarbonImmutable::now('Asia/Bangkok')->addDays(45)->toDateString();
    $prior = CarbonImmutable::parse($seasonStart)->subDay()->toDateString();
    $after = CarbonImmutable::parse($seasonStart)->addDays(2)->toDateString();
    $outside = Quotation::offers($suite, $prior, $after, $now);
    $inside = Quotation::offers($suite, $seasonStart, $after, $now);
    $verify($outside['offers'][0]['policy_name'] === 'Standard Flexible', 'stay spanning a season retains its check-in-night policy');
    $verify($inside['offers'][0]['policy_name'] === 'Strict Non-Refundable', 'check-in within seasonal override resolves stricter policy');
    $verify($outside['offers'][1]['policy_name'] === 'Strict Non-Refundable', 'rate-plan policy overrides the materialised check-in policy');
    $quote = Quotation::offers($suite, $in, $out, $now);
    $offer = $quote['offers'][0];
    $verify($quote['available'] === 2, 'fresh pool contains two sellable suite tokens');
    $first = Booking::hold($suite, $offer['id'], $in, $out, $offer['revision_id'], $offer['total_cents']);
    $verify(Quotation::offers($wing, $in, $out, Booking::clock())['available'] === 0, 'one suite hold blocks whole-wing listing');
    $c = Booking::calendar($wing, $in, $out, Booking::clock());
    $verify($c['days'][0]['state'] === 'unavailable' && ! $c['days'][0]['can_check_in'] && $c['days'][0]['held_tokens'] === 1, 'calendar reflects shared-pool hold for whole wing');
    $start = microtime(true) + 1.5;
    $workers = [];
    foreach (range(1, 2) as $i) {
        $handle = proc_open([PHP_BINARY, __DIR__.'/hold-worker.php', $in, $out, (string) $start], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        fclose($pipes[0]);
        $workers[] = [$handle, $pipes];
    }
    $results = [];
    foreach ($workers as [$handle,$pipes]) {
        $json = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($handle);
        $verify($code === 0, "independent worker completed: $err");
        $results[] = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
    $statuses = array_column($results, 'status');
    sort($statuses);
    $verify($statuses === [201, 409], 'two independent workers competing for last room yield one success and one conflict');
    $verify(Quotation::offers($suite, $in, $out, Booking::clock())['available'] === 0, 'no oversell after simultaneous holds');
    $winner = collect($results)->firstWhere('status', 201)['reservation'];
    $win = Booking::byToken($winner['guest_token']);
    $book = Booking::transition($win, 'confirm');
    $verify($book['status'] === 'confirmed', 'hold converted to confirmed booking');
    $repeat = Booking::transition($win, 'confirm');
    $verify($repeat['confirmed_at'] === $book['confirmed_at'], 'duplicate confirmation is idempotent');
    $oldRev = $book['policy_revision_id'];
    $policyId = $win->cancellation_policy_id;
    $revision = PolicyRevision::create(['cancellation_policy_id' => $policyId, 'rules' => json_encode(['tiers' => [['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 0, 'grace_threshold_hours' => 0]), 'created_at' => Booking::clock()])->id;
    DB::table('cancellation_policies')->where('id', $policyId)->update(['active_revision_id' => $revision]);
    $verify(Quotation::offers($suite, $in, $out, Booking::clock())['offers'][0]['revision_id'] === $revision, 'new quote sees updated revision');
    $original = Booking::state(DB::table('reservations')->find($win->id), Booking::clock());
    $verify($original['policy_revision_id'] === $oldRev && $original['preview_refund_cents'] > 0, 'confirmed reservation retains original rules after policy edit');
    $cancel = Booking::transition($win, 'cancel');
    $repeat = Booking::transition($win, 'cancel');
    $verify($cancel['refund_cents'] === $repeat['refund_cents'] && $cancel['status'] === 'cancelled', 'duplicate cancellation preserves original refund exactly');
    $verify(Quotation::offers($suite, $in, $out, Booking::clock())['available'] === 1, 'cancellation restores capacity once');
    $held = Booking::byToken($first['guest_token']);
    DB::table('reservations')->where('id', $held->id)->update(['expires_at' => Booking::clock()->subSecond()]);
    $verify(Quotation::offers($suite, $in, $out, Booking::clock())['available'] === 2, 'expired hold releases inventory with no background job');
    try {
        Booking::hold($suite, $offer['id'], $in, $out, $oldRev, $offer['total_cents']);
        $verify(false, 'stale revision accepted');
    } catch (ConflictHttpException) {
        $verify(true, 'stale quoted cancellation revision is rejected');
    }
    try {
        Booking::hold($suite, $offer['id'], $in, $out, $revision, $offer['total_cents'] - 1);
        $verify(false, 'stale price accepted');
    } catch (ConflictHttpException) {
        $verify(true, 'stale quoted total is rejected');
    }
    try {
        Booking::transition($held, 'confirm');
        $verify(false, 'expired hold incorrectly revived');
    } catch (ConflictHttpException) {
        $verify(true, 'expired hold cannot be revived');
    }
});
