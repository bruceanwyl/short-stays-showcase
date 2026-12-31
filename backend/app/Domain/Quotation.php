<?php

declare(strict_types=1);

namespace App\Domain;

use App\Models\CancellationPolicy;
use App\Models\DailyRate;
use App\Models\PolicyRevision;
use App\Models\RatePlan;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Quote a stay from the arrival rules and shared pool availability.
 */

final class Quotation
{
    /**
     * Validate the stay and enumerate occupied dates excluding departure.
     */

    public static function nights(string $in, string $out, ?CarbonImmutable $now = null): array
    {
        $start = CarbonImmutable::parse($in, 'UTC')->startOfDay();
        $end = CarbonImmutable::parse($out, 'UTC')->startOfDay();
        $today = ($now ?? Booking::clock())->setTimezone(Cancellation::TIMEZONE)->toDateString();
        if ($in < $today || $end->lte($start) || $start->diffInDays($end) > 30) {
            throw ValidationException::withMessages(['check_in' => 'Choose 1–30 nights beginning today or later.']);
        }
        $dates = [];
        for ($d = $start; $d->lt($end); $d = $d->addDay()) {
            $dates[] = $d->toDateString();
        }

        return $dates;
    }

    /**
     * Quote eligible plans against the arrival policy, nightly inventory and guest mix.
     */

    public static function offers(string $roomId, string $in, string $out, CarbonImmutable $now, ?int $guests = null, array $addons = []): array
    {
        $dates = self::nights($in, $out, $now);
        $room = RoomType::query()->find($roomId);
        abort_unless($room, 404);
        $daily = DailyRate::query()->where('room_type_id', $roomId)->whereIn('night', $dates)->get()->keyBy('night');
        $config = Pricing::config($room);
        if (end($dates) > Pricing::lastNight($config, $now)) {
            throw ValidationException::withMessages(['check_out' => 'The stay exceeds this listing’s booking window.']);
        }
        foreach ($dates as $night) {
            if (! Pricing::computed($room, $night)['priced']) {
                throw ValidationException::withMessages(['check_in' => 'A night in this stay has no effective base rate.']);
            }
        }
        $arrivalRate = $daily->get($in) ?? (object) Pricing::computed($room, $in);
        $departureRate = DailyRate::query()->where('room_type_id', $roomId)->where('night', $out)->first() ?? (object) Pricing::computed($room, $out);
        if ($arrivalRate->closed_to_arrival) {
            throw ValidationException::withMessages(['check_in' => 'Closed to arrival on this date.']);
        }
        if ($departureRate->closed_to_departure) {
            throw ValidationException::withMessages(['check_out' => 'Closed to departure on this date.']);
        }
        $guests = $guests ?? ($config['basis'] === 'per_room' ? $config['included_guests'] : 2);
        if ($guests < 1 || ($config['max_guests'] !== null && $guests > $config['max_guests'])) {
            throw ValidationException::withMessages(['guests' => 'Guest count exceeds this accommodation’s capacity.']);
        }
        if ($in === $now->setTimezone(Cancellation::TIMEZONE)->toDateString() && $now->setTimezone(Cancellation::TIMEZONE)->format('H:i') >= $config['cutoff']) {
            throw ValidationException::withMessages(['check_in' => 'The same-day arrival cutoff has passed.']);
        }
        $first = $daily->get($in) ?? (object) Pricing::computed($room, $in);
        $min = (int) ($first?->min_stay ?? $room->min_stay);
        $max = (int) ($first?->max_stay ?? $room->max_stay);
        if (count($dates) < $min) {
            throw ValidationException::withMessages(['check_out' => "This arrival requires at least $min nights."]);
        }
        if (count($dates) > $max) {
            throw ValidationException::withMessages(['check_out' => "This arrival permits a maximum of $max nights."]);
        }
        $nightly = array_map(function ($night) use ($daily, $room, $config, $guests) {
            $rate = $daily->get($night) ?? (object) Pricing::computed($room, $night);

            return ['night' => $night,
                'cents' => (int) $rate->nightly_cents * ($config['basis'] === 'per_guest' ? $guests : 1),
                'included_guests' => (int) $rate->included_guests,
                'extra_cents' => $config['basis'] === 'per_room' ? max(0, $guests - (int) $rate->included_guests) * (int) $rate->extra_guest_cents : 0];
        }, $dates);
        $subtotal = array_sum(array_column($nightly, 'cents'));
        $extra = array_sum(array_column($nightly, 'extra_cents'));
        $charges = Pricing::charges($config, $guests, count($dates), $subtotal, $addons);
        $lead = (int) CarbonImmutable::parse($now->setTimezone(Cancellation::TIMEZONE)->toDateString())->diffInDays(CarbonImmutable::parse($in));
        $capacity = Booking::capacity($room->resource_pool_id, $dates, $now);
        $available = intdiv(min(array_column($capacity, 'available')), (int) $room->tokens_required);
        $offers = [];
        foreach (RatePlan::query()->where('room_type_id', $roomId)->where('active', true)->orderBy('id')->get() as $plan) {
            if (count($dates) < $plan->minimum_nights || $lead < $plan->minimum_lead_days) {
                continue;
            }
            $policyId = $plan->cancellation_policy_id ?? $first?->cancellation_policy_id ?? $room->cancellation_policy_id;
            $policy = CancellationPolicy::where('property_id', $room->propertyId())->findOrFail($policyId);
            $revision = PolicyRevision::query()->where('cancellation_policy_id', $policyId)->find($policy->active_revision_id);
            $rules = json_decode($revision->rules, true, 512, JSON_THROW_ON_ERROR);
            $value = $plan->adjustment_value ?? $plan->discount_basis_points;
            $adjusted = $plan->adjustment_type === 'fixed' ? $value * count($dates) * ($config['basis'] === 'per_guest' ? $guests : 1) : Pricing::adjust($subtotal, $plan->adjustment_type, $value);
            $discount = $subtotal - $adjusted;
            $stay = $adjusted + $extra + $charges['checkout'] + $charges['property'];
            $due = $stay - $charges['property'] + $charges['deposit'];
            $offers[] = ['id' => $plan->id,
                'name' => $plan->name,
                'subtotal_cents' => $subtotal,
                'discount_cents' => $discount,
                'total_cents' => $due,
                'stay_cents' => $stay,
                'extra_guest_cents' => $extra,
                'charges' => $charges,
                'refundable_basis_cents' => $due - $charges['deposit'],
                'nightly' => $nightly,
                'policy_id' => $policyId,
                'revision_id' => $revision->id,
                'policy_name' => $policy->name,
                'rules' => $rules,
                'cancellation' => Cancellation::evaluate($rules, $in, $now, null, $config['check_in_time'])];
        }

        return ['room_id' => $roomId,
            'check_in' => $in,
            'check_out' => $out,
            'nights' => count($dates),
            'min_stay' => $min,
            'max_stay' => $max,
            'available' => $available,
            'currency' => 'USD',
            'offers' => $offers,
            'capacity' => $capacity,
            'guests' => $guests,
            'pricing_basis' => $config['basis'],
            'included_guests' => min(array_column($nightly, 'included_guests')),
            'included_guests_max' => max(array_column($nightly, 'included_guests')),
            'server_now' => $now->toIso8601String()];
    }
}
