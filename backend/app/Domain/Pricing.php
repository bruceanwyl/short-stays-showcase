<?php

declare(strict_types=1);

namespace App\Domain;

use App\Models\CancellationPolicy;
use App\Models\DailyRate;
use App\Models\ResourcePool;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class Pricing
{
    /**
     * Build initial prices and occupancy rules from the owning pool and listing.
     */

    public static function defaults(object $room): array
    {
        $today = CarbonImmutable::now(Cancellation::TIMEZONE)->startOfDay();
        $strict = CancellationPolicy::where('property_id', ResourcePool::findOrFail($room->resource_pool_id)->property_id)->whereIn('name', ['Strict Non-Refundable', 'Advance Saver'])->value('id');

        return ['basis' => 'per_room', 'included_guests' => 2, 'max_guests' => min(50, $room->tokens_required * 4), 'extra_guest_cents' => 2500,
            'deposit_mode' => 'offline', 'deposit_cents' => 10000, 'cutoff' => '19:00', 'check_in_time' => Cancellation::CHECK_IN_TIME,
            'dow' => [['days' => [6, 7],
                'type' => 'value_up',
                'value' => 3500,
                'extra_type' => 'value_up',
                'extra_value' => 0,
                'min_stay' => 2,
                'max_stay' => 7]],
            'seasons' => $strict ? [['name' => 'Quiet season',
                'start' => $today->addDays(45)->toDateString(),
                'end' => $today->addDays(50)->toDateString(),
                'days' => range(1, 7),
                'type' => 'value_up',
                'value' => 0,
                'extra_type' => 'value_up',
                'extra_value' => 0,
                'policy_id' => $strict]] : [],
            'overrides' => [],
            'addons' => [],
            'redact_address' => false,
            'max_advance_booking_days' => 365,
            'bookable_until_date' => null,
            'base_rates' => null,
            'check_out_time' => '11:00',
            'address' => '12 Fictional Garden Lane',
            'locality' => 'Alder Bay, Thailand (fictional)',
            'sleeping_spaces' => [],
            'amenities' => []];
    }

    /**
     * Supply optional charges for the original garden listings.
     */

    public static function demoExamples(object $room, array $c): array
    {
        if (! in_array($room->slug, ['garden-suite', 'garden-wing'], true)) {
            return $c;
        }
        $c['addons'] = [
            ['id' => 'cleaning',
                'name' => 'Departure cleaning',
                'type' => 'per_stay',
                'value' => $room->slug === 'garden-wing' ? 4500 : 3000,
                'mandatory' => true,
                'pay_at_property' => false],
            ['id' => 'breakfast',
                'name' => 'Garden breakfast',
                'type' => 'per_person_night',
                'value' => 1200,
                'mandatory' => false,
                'pay_at_property' => false],
            ['id' => 'transfer',
                'name' => 'Local transfer',
                'type' => 'per_stay',
                'value' => 2000,
                'mandatory' => false,
                'pay_at_property' => true],
        ];
        if ($room->slug === 'garden-wing') {
            $c['deposit_mode'] = 'charge_and_refund';
            $c['deposit_cents'] = 25000;
        }

        return $c;
    }

    /**
     * Expand older room settings without modifying stored pricing rules.
     */

    public static function config(object $room): array
    {
        return $room->pricing_config ? array_replace(['max_advance_booking_days' => 365,
            'bookable_until_date' => null,
            'base_rates' => null,
            'check_out_time' => '11:00',
            'address' => '12 Fictional Garden Lane',
            'locality' => 'Alder Bay, Thailand (fictional)',
            'sleeping_spaces' => [],
            'amenities' => []], json_decode($room->pricing_config, true, 512, JSON_THROW_ON_ERROR)) : self::defaults($room);
    }

    /**
     * Resolve the earlier of the rolling and fixed booking limits.
     */

    public static function lastNight(array $c, CarbonImmutable $now): string
    {
        $rolling = $now->setTimezone(Cancellation::TIMEZONE)->startOfDay()->addDays($c['max_advance_booking_days'])->toDateString();

        return min($rolling, $c['bookable_until_date'] ?? $rolling);
    }

    /**
     * Apply a monetary or basis-point adjustment using integer arithmetic.
     */

    public static function adjust(int $base, string $type, int $value): int
    {
        return max(0, match ($type) {
            'fixed' => $value,'percentage_up' => intdiv($base * (10000 + $value) + 5000, 10000),'percentage_down' => intdiv($base * (10000 - $value) + 5000, 10000),'value_up' => $base + $value,'value_down' => $base - $value,default => $base
        });
    }

    /**
     * Resolve base, season, weekday and manual rates for a single night.
     */

    public static function computed(object $r, string $night): array
    {
        $c = self::config($r);
        $weekday = CarbonImmutable::parse($night)->isoWeekday();
        $rate = (int) $r->base_nightly_cents;
        $extra = (int) $c['extra_guest_cents'];
        $min = (int) $r->min_stay;
        $max = (int) $r->max_stay;
        $policy = $r->cancellation_policy_id;
        $included = (int) $c['included_guests'];
        $priced = true;
        $cta = false;
        $ctd = false;
        if (is_array($c['base_rates'])) {
            $base = null;
            foreach ($c['base_rates'] as $b) {
                if ($b['start_date'] <= $night && (! $base || $b['start_date'] > $base['start_date'])) {
                    $base = $b;
                }
            }
            $priced = $base !== null;
            if ($base) {
                $rate = $base['nightly_cents'];
                $extra = $base['extra_guest_cents'];
                $included = $base['included_guests'];
                $min = $base['min_stay'];
                $max = $base['max_stay'];
            }
        }
        $layers = [];
        foreach ($c['seasons'] as $s) {
            if ($s['start'] <= $night && $s['end'] >= $night && in_array($weekday, $s['days'])) {
                $layers[] = $s;
                $cta = (bool) ($s['closed_to_arrival'] ?? false);
                $ctd = (bool) ($s['closed_to_departure'] ?? false);
                break;
            }
        }
        foreach ($c['dow'] as $d) {
            if (in_array($weekday, $d['days'])) {
                $layers[] = $d;
                break;
            }
        }
        foreach ($layers as $s) {
            $rate = self::adjust($rate, $s['type'], $s['value']);
            $extra = self::adjust($extra, $s['extra_type'], $s['extra_value']);
            $min = $s['min_stay'] ?? $min;
            $max = min($max, $s['max_stay'] ?? $max);
            $policy = $s['policy_id'] ?? $policy;
        }
        $manual = false;
        foreach ($c['overrides'] as $o) {
            if ($o['date'] === $night) {
                $rate = $o['cents'];
                $manual = true;
                $priced = true;
                $cta = (bool) ($o['closed_to_arrival'] ?? $cta);
                $ctd = (bool) ($o['closed_to_departure'] ?? $ctd);
                break;
            }
        }

        return ['nightly_cents' => intdiv($rate + 50, 100) * 100,
            'extra_guest_cents' => intdiv($extra + 50, 100) * 100,
            'min_stay' => min($min, $max),
            'max_stay' => $max,
            'cancellation_policy_id' => $policy,
            'manual_override' => $manual,
            'included_guests' => $included,
            'closed_to_arrival' => $cta,
            'closed_to_departure' => $ctd,
            'priced' => $priced];
    }

    /**
     * Rematerialize nightly prices while preserving manual dates beyond the horizon.
     */

    public static function rebuild(object $room): void
    {
        $today = CarbonImmutable::now(Cancellation::TIMEZONE)->startOfDay();
        $rows = [];
        $c = self::config($room);
        $end = min($today->addDays(1125)->toDateString(), CarbonImmutable::parse(self::lastNight($c, $today))->addDays(30)->toDateString());
        $modern = Schema::hasColumn('daily_rates', 'included_guests');
        $columns = ['nightly_cents', 'extra_guest_cents', 'min_stay', 'max_stay', 'cancellation_policy_id', 'manual_override'];
        if ($modern) {
            $columns = array_merge($columns, ['included_guests', 'closed_to_arrival', 'closed_to_departure']);
        }
        // Explicit manual overrides survive the horizon; no computed row without a valid base rate.
        $unpriced = [];
        for ($d = $today; $d->toDateString() <= $end; $d = $d->addDay()) {
            $night = $d->toDateString();
            $computed = self::computed($room, $night);
            if (! $computed['priced']) {
                $unpriced[] = $night;

                continue;
            }$rows[] = ['room_type_id' => $room->id, 'night' => $night, ...array_intersect_key($computed, array_flip($columns))];
        }
        foreach (array_chunk($rows, 100) as $batch) {
            DailyRate::query()->upsert($batch, ['room_type_id', 'night'], $columns);
        }
        if ($modern) {
            $manualDates = array_column($c['overrides'], 'date');
            // Overrides outside the rebuilt window remain expressly authored.
            foreach ($manualDates as $night) {
                if ($night > $end) {
                    $computed = self::computed($room, $night);
                    DailyRate::query()->upsert([['room_type_id' => $room->id,
                        'night' => $night, ...array_intersect_key($computed, array_flip($columns))]], ['room_type_id', 'night'], $columns);
                }
            }
            DailyRate::query()->where('room_type_id', $room->id)->where('night', '>', $end)->where('manual_override', true)->whereNotIn('night', $manualDates)->delete();
            DailyRate::query()->where('room_type_id', $room->id)->where('night', '>', $end)->where('manual_override', false)->delete();
            foreach (array_chunk($unpriced, 100) as $batch) {
                DailyRate::query()->where('room_type_id', $room->id)->whereIn('night', $batch)->delete();
            }
        }
    }

    /**
     * Extend only the missing computed tail. full rebuild remains the explicit rule-edit operation.
     */

    public static function extend(object $room): int
    {
        $today = CarbonImmutable::now(Cancellation::TIMEZONE)->startOfDay();
        $c = self::config($room);
        $end = min($today->addDays(1125)->toDateString(), CarbonImmutable::parse(self::lastNight($c, $today))->addDays(30)->toDateString());
        $last = DailyRate::query()->where('room_type_id', $room->id)->where('manual_override', false)->max('night');
        $start = $last ? max($today->toDateString(), CarbonImmutable::parse($last)->addDay()->toDateString()) : $today->toDateString();
        $rows = [];
        for ($d = CarbonImmutable::parse($start); $d->toDateString() <= $end; $d = $d->addDay()) {
            $date = $d->toDateString();
            $computed = self::computed($room, $date);
            if (! $computed['priced']) {
                continue;
            }unset($computed['priced']);
            $rows[] = ['room_type_id' => $room->id, 'night' => $date, ...$computed];
        }
        foreach (array_chunk($rows, 90) as $batch) {
            DailyRate::query()->upsert($batch, ['room_type_id', 'night'], ['nightly_cents', 'extra_guest_cents', 'min_stay', 'max_stay', 'cancellation_policy_id', 'manual_override', 'included_guests', 'closed_to_arrival', 'closed_to_departure']);
        }

        return count($rows);
    }

    /**
     * Redact the street when the listing requires approximate public location.
     */

    public static function location(object $room): array
    {
        $c = self::config($room);
        $redact = $c['redact_address'];

        return ['is_redacted' => $redact,
            'street_address' => $redact ? null : $c['address'],
            'apartment_suite' => null,
            'geocode_provider' => null,
            'geocode_place_id' => null,
            'locality' => $c['locality'],
            'map_display_mode' => $redact ? 'approximate_circle' : 'exact_pin',
            'redacted_text' => $redact ? 'Exact address is shared after confirmation.' : null];
    }

    /**
     * Separate checkout charges, on-site fees and refundable deposits.
     */

    public static function charges(array $c, int $guests, int $nights, int $subtotal, array $selected): array
    {
        $lines = [];
        $due = 0;
        $property = 0;
        $known = array_column($c['addons'], 'id');
        if (array_diff($selected, $known)) {
            throw ValidationException::withMessages(['addons' => 'An add-on is no longer available.']);
        }
        foreach ($c['addons'] as $a) {
            if ($a['mandatory'] || in_array($a['id'], $selected, true)) {
                $amount = match ($a['type']) {
                    'per_stay' => $a['value'],'per_night' => $a['value'] * $nights,'per_person' => $a['value'] * $guests,'per_person_night' => $a['value'] * $guests * $nights,'percentage' => intdiv($subtotal * $a['value'] + 5000, 10000)
                };
                $lines[] = ['name' => $a['name'], 'cents' => $amount, 'pay_at_property' => $a['pay_at_property']];
                if ($a['pay_at_property']) {
                    $property += $amount;
                } else {
                    $due += $amount;
                }
            }
        }

        return ['lines' => $lines,
            'checkout' => $due,
            'property' => $property,
            'deposit' => $c['deposit_mode'] === 'charge_and_refund' ? $c['deposit_cents'] : 0,
            'offline_deposit' => $c['deposit_mode'] === 'offline' ? $c['deposit_cents'] : 0];
    }
}
