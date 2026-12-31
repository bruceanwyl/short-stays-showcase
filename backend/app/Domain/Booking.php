<?php

declare(strict_types=1);

namespace App\Domain;

use App\Models\DailyRate;
use App\Models\MaintenanceBlock;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class Booking
{
    /**
     * Read the UTC booking clock at database precision.
     */

    public static function clock(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC')->floorSecond();
    }

    /**
     * Subtract overlapping closures, live holds and confirmations once per physical pool.
     */

    public static function capacity(string $poolId, array $nights, CarbonImmutable $now): array
    {
        $pool = ResourcePool::query()->find($poolId);
        abort_unless($pool, 404);
        $first = $nights[0];
        $end = CarbonImmutable::parse(end($nights))->addDay()->toDateString();
        $reservations = Reservation::query()->where('resource_pool_id', $poolId)->where('check_in', '<', $end)->where('check_out', '>', $first)
            ->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($h) => $h->where('status', 'held')->where('expires_at', '>', $now)))->get();
        $blocks = MaintenanceBlock::query()->where('resource_pool_id', $poolId)->where('start_date', '<', $end)->where('end_date', '>', $first)->get();

        return array_map(function ($night) use ($reservations, $blocks, $pool) {
            $held = 0;
            $confirmed = 0;
            $blocked = 0;
            foreach ($reservations as $r) {
                if ($r->check_in <= $night && $r->check_out > $night) {
                    if ($r->status === 'held') {
                        $held += $r->tokens;
                    } else {
                        $confirmed += $r->tokens;
                    }
                }
            }
            foreach ($blocks as $b) {
                if ($b->start_date <= $night && $b->end_date > $night) {
                    $blocked += $b->tokens;
                }
            }

            return ['night' => $night,
                'capacity' => $pool->capacity,
                'held' => $held,
                'confirmed' => $confirmed,
                'blocked' => $blocked,
                'available' => max(0, $pool->capacity - $held - $confirmed - $blocked)];
        }, $nights);
    }

    /**
     * Two-month guest calendar: rates and live pool capacity use the same rules as quotes.
     */

    public static function calendar(string $roomId, string $from, string $to, CarbonImmutable $now): array
    {
        $room = RoomType::query()->find($roomId);
        abort_unless($room, 404);
        $start = CarbonImmutable::parse($from, 'UTC')->startOfDay();
        $end = CarbonImmutable::parse($to, 'UTC')->startOfDay();
        $today = $now->setTimezone(Cancellation::TIMEZONE)->toDateString();
        $config = Pricing::config($room);
        $maxIn = Pricing::lastNight($config, $now);
        $maxOut = CarbonImmutable::parse($maxIn, 'UTC')->addDay()->toDateString();
        if ($end->lt($start) || $start->diffInDays($end) > 65 || $from < CarbonImmutable::parse($today, 'UTC')->startOfMonth()->subMonths(1)->toDateString() || $from > CarbonImmutable::parse($today, 'UTC')->addDays(1125)->toDateString()) {
            throw ValidationException::withMessages(['start_date' => 'Choose a calendar window of up to 66 days within the booking horizon.']);
        }
        $dates = [];
        for ($d = $start; $d->lte($end); $d = $d->addDay()) {
            $dates[] = $d->toDateString();
        }
        $rates = DailyRate::query()->where('room_type_id', $roomId)->whereIn('night', $dates)->get()->keyBy('night');
        $capacity = self::capacity($room->resource_pool_id, $dates, $now);
        $config = Pricing::config($room);
        $cutoffPassed = $now->setTimezone(Cancellation::TIMEZONE)->format('H:i') >= $config['cutoff'];
        $days = array_map(function ($entry) use ($room, $rates, $today, $maxIn, $maxOut, $cutoffPassed) {
            $date = $entry['night'];
            $computed = Pricing::computed($room, $date);
            $rate = $rates->get($date) ?? (object) $computed;
            $units = intdiv($entry['available'], (int) $room->tokens_required);
            $past = $date < $today;
            $outside = $date > $maxIn;
            $priced = $computed['priced'];
            $cta = (bool) $rate->closed_to_arrival;
            $ctd = (bool) $rate->closed_to_departure;

            return ['date' => $date,
                'price_cents' => $past || $outside || ! $priced ? null : (int) ($rate?->nightly_cents ?? $room->base_nightly_cents),
                'available_units' => $units,
                'capacity_units' => intdiv($entry['capacity'], (int) $room->tokens_required),
                'capacity_tokens' => $entry['capacity'],
                'held_tokens' => $entry['held'],
                'confirmed_tokens' => $entry['confirmed'],
                'blocked_tokens' => $entry['blocked'],
                'min_stay' => (int) ($rate?->min_stay ?? $room->min_stay), 'max_stay' => (int) ($rate?->max_stay ?? $room->max_stay),
                'state' => $past ? 'past' : ($outside ? 'outside' : ($units < 1 || ! $priced ? 'unavailable' : 'available')),
                'closed_to_arrival' => $cta, 'closed_to_departure' => $ctd, 'included_guests' => (int) $rate->included_guests,
                'night_available' => ! $past && ! $outside && $units > 0 && $priced,
                'can_check_in' => ! $past && ! $outside && $units > 0 && $priced && ! $cta && ! ($date === $today && $cutoffPassed),
                'can_check_out' => ! $past && $date <= $maxOut && ! $ctd,
            ];
        }, $capacity);

        return ['room_id' => $roomId,
            'currency' => 'USD',
            'timezone' => Cancellation::TIMEZONE,
            'today' => $today,
            'max_check_in' => $maxIn,
            'max_check_out' => $maxOut,
            'server_now' => $now->toIso8601String(),
            'days' => $days,
            'location' => Pricing::location($room),
            'check_in_time' => $config['check_in_time'],
            'cutoff' => $config['cutoff']];
    }

    /**
     * Lock the pool and reprice before issuing a short-lived guest capability.
     */

    public static function hold(string $roomId, string $planId, string $in, string $out, ?string $expectedRevision, ?int $expectedTotal, ?int $guests = null, array $addons = []): array
    {
        $room = RoomType::query()->find($roomId);
        abort_unless($room, 404);

        return DB::transaction(function () use ($room, $roomId, $planId, $in, $out, $expectedRevision, $expectedTotal, $guests, $addons) {
            // Serialize all mutations for the same shared physical inventory, not merely the listing.
            ResourcePool::query()->where('id', $room->resource_pool_id)->lockForUpdate()->first();
            $current = RoomType::query()->find($roomId);
            abort_unless($current->published, 409, 'This listing is not published.');
            $now = self::clock();
            $quote = Quotation::offers($roomId, $in, $out, $now, $guests, $addons);
            if ($quote['available'] < 1) {
                throw new ConflictHttpException('Those dates are no longer available.');
            }
            $offer = collect($quote['offers'])->firstWhere('id', $planId);
            if (! $offer) {
                throw ValidationException::withMessages(['rate_plan_id' => 'This rate plan does not apply.']);
            }
            if (($expectedRevision !== null && $offer['revision_id'] !== $expectedRevision) || ($expectedTotal !== null && $offer['total_cents'] !== $expectedTotal)) {
                throw new ConflictHttpException('The rate or cancellation terms changed. Refresh the quote before booking.');
            }
            $id = (string) Str::uuid();
            $token = Str::random(64);
            $expires = $now->addSeconds((int) config('booking.hold_seconds', 120));
            Reservation::create([
                'id' => $id, 'guest_token_hash' => hash('sha256', $token), 'reference' => 'AT-'.strtoupper(Str::random(9)),
                'resource_pool_id' => $room->resource_pool_id,
                'room_type_id' => $roomId,
                'rate_plan_id' => $planId,
                'cancellation_policy_id' => $offer['policy_id'],
                'policy_revision_id' => $offer['revision_id'],
                'check_in' => $in,
                'check_out' => $out,
                'tokens' => $room->tokens_required,
                'total_cents' => $offer['total_cents'],
                'policy_snapshot' => json_encode(['name' => $offer['policy_name'],
                    'rules' => $offer['rules'],
                    'timezone' => Cancellation::TIMEZONE,
                    'check_in_time' => Pricing::config($room)['check_in_time']], JSON_THROW_ON_ERROR),
                'quote_snapshot' => json_encode(['room' => $room->name,
                    'rate_plan' => $offer['name'],
                    'nightly' => $offer['nightly'],
                    'discount_cents' => $offer['discount_cents'],
                    'guests' => $quote['guests'],
                    'confirmed_address' => Pricing::config($current)['address'].', '.Pricing::config($current)['locality'],
                    'stay_cents' => $offer['stay_cents'],
                    'charges' => $offer['charges'],
                    'refundable_basis_cents' => $offer['refundable_basis_cents']], JSON_THROW_ON_ERROR),
                'status' => 'held', 'expires_at' => $expires, 'created_at' => $now, 'updated_at' => $now,
            ]);

            return [...self::state(Reservation::query()->find($id), $now), 'guest_token' => $token];
        }, 3);
    }

    /**
     * Find the reservation by token digest within the requested storefront.
     */

    public static function byToken(string $token, ?Property $property = null): object
    {
        abort_unless(strlen($token) === 64, 404);
        $row = Reservation::query()->when($property, fn ($q) => $q->atProperty($property))->where('guest_token_hash', hash('sha256', $token))->first();
        abort_unless($row, 404);

        return $row;
    }

    /**
     * Project frozen terms, deriving expiry and refunds at the supplied instant.
     */

    public static function state(object $r, CarbonImmutable $now): array
    {
        $policy = json_decode($r->policy_snapshot, true);
        $quote = json_decode($r->quote_snapshot, true);
        $status = $r->status === 'held' && $now->gte(CarbonImmutable::parse($r->expires_at, 'UTC')) ? 'expired' : $r->status;
        $booked = $r->confirmed_at ? CarbonImmutable::parse($r->confirmed_at, 'UTC') : null;
        $preview = Cancellation::evaluate($policy['rules'], $r->check_in, $now, $booked, $policy['check_in_time'] ?? Cancellation::CHECK_IN_TIME);

        return ['id' => $r->id,
            'room_type_id' => $r->room_type_id,
            'reference' => $r->reference,
            'status' => $status,
            'check_in' => $r->check_in,
            'check_out' => $r->check_out,
            'total_cents' => $r->total_cents, 'room' => $quote['room'], 'rate_plan' => $quote['rate_plan'], 'policy' => $policy['name'],
            'policy_revision_id' => $r->policy_revision_id,
            'currency' => 'USD',
            'expires_at' => CarbonImmutable::parse($r->expires_at, 'UTC')->toIso8601String(),
            'server_now' => $now->toIso8601String(), 'confirmed_at' => $r->confirmed_at, 'refund_cents' => $r->refund_cents,
            'cancellation' => $preview,
            'guests' => $quote['guests'] ?? 2,
            'confirmed_address' => $status === 'confirmed' ? ($quote['confirmed_address'] ?? '12 Fictional Garden Lane, Alder Bay, Thailand (fictional)') : null,
            'stay_cents' => $quote['stay_cents'] ?? $r->total_cents,
            'charges' => $quote['charges'] ?? null,
            'preview_refund_cents' => intdiv(($quote['refundable_basis_cents'] ?? $r->total_cents) * $preview['refund_bps'] + 5000, 10000) + ($quote['charges']['deposit'] ?? 0)];
    }

    /**
     * Serialize confirmation or release under the pool lock and preserve repeated outcomes.
     */

    public static function transition(object $r, string $action): array
    {
        return DB::transaction(function () use ($r, $action) {
            ResourcePool::query()->where('id', $r->resource_pool_id)->lockForUpdate()->first();
            $current = Reservation::query()->where('id', $r->id)->lockForUpdate()->first();
            abort_unless($current, 404);
            $now = self::clock();
            $state = self::state($current, $now);
            if ($action === 'confirm') {
                if ($state['status'] === 'confirmed') {
                    return $state;
                }
                if ($state['status'] !== 'held') {
                    throw new ConflictHttpException('This reservation can no longer be confirmed.');
                }
                $changes = ['status' => 'confirmed', 'confirmed_at' => $now];
            } else {
                if ($state['status'] === 'cancelled') {
                    return $state;
                }
                if (! in_array($state['status'], ['held', 'confirmed'], true)) {
                    throw new ConflictHttpException('This reservation is no longer active.');
                }
                $changes = ['status' => 'cancelled',
                    'cancelled_at' => $now,
                    'refund_cents' => $state['status'] === 'confirmed' ? $state['preview_refund_cents'] : 0];
            }
            Reservation::query()->where('id', $current->id)->update([...$changes, 'updated_at' => $now]);

            return self::state(Reservation::query()->find($current->id), $now);
        }, 3);
    }
}
