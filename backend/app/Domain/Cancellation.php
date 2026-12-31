<?php

declare(strict_types=1);

namespace App\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Pure rule evaluator. all money values are integer minor units.
 */

final class Cancellation
{
    public const TIMEZONE = 'Asia/Bangkok';

    public const CHECK_IN_TIME = '14:00';

    /**
     * Check the structure and consistency of the submitted rules.
     */

    public static function validate(array $rules): array
    {
        $tiers = $rules['tiers'] ?? [];
        $grace = (int) ($rules['grace_hours'] ?? 0);
        $threshold = (int) ($rules['grace_threshold_hours'] ?? 0);
        if (! is_array($tiers) || ! $tiers || $grace < 0 || $grace > 168 || $threshold < 0 || $threshold > 2160) {
            throw ValidationException::withMessages(['rules' => 'Supply one or more tiers and valid grace hours.']);
        }
        $lastDays = PHP_INT_MAX;
        $lastRefund = 10001;
        foreach ($tiers as $tier) {
            if (! is_array($tier)) {
                throw ValidationException::withMessages(['rules' => 'Each tier must be an object.']);
            }
            $days = $tier['days'] ?? -1;
            $refund = $tier['refund_bps'] ?? -1;
            if (! is_int($days) || ! is_int($refund) || $days < 0 || $days > 365 || $days >= $lastDays || $refund < 0 || $refund > 10000 || $refund > $lastRefund) {
                throw ValidationException::withMessages(['rules' => 'Tiers must have strictly descending day cutoffs and non-increasing refund percentages.']);
            }
            $lastDays = $days;
            $lastRefund = $refund;
        }
        if ($lastDays !== 0 || $lastRefund !== 0) {
            throw ValidationException::withMessages(['rules' => 'Finish with the zero-day, zero-refund tier.']);
        }

        return ['tiers' => array_values($tiers), 'grace_hours' => $grace, 'grace_threshold_hours' => $threshold];
    }

    /**
     * Convert property-local arrival to the contract cutoff anchor.
     */

    public static function anchor(string $checkIn, string $time = self::CHECK_IN_TIME): CarbonImmutable
    {
        return CarbonImmutable::parse($checkIn.' '.$time, self::TIMEZONE)->utc();
    }

    /**
     * Resolve cancellation cutoffs for the selected check-in.
     */

    public static function timeline(array $rules, string $checkIn, string $time = self::CHECK_IN_TIME): array
    {
        $anchor = self::anchor($checkIn, $time);
        $result = [];
        $last = array_key_last($rules['tiers']);
        foreach ($rules['tiers'] as $i => $tier) {
            $cutoff = $anchor->subHours($tier['days'] * 24);
            // The final non-refundable interval starts at the preceding refund cutoff,
            // not at its mathematical zero-day sentinel.
            $displayCutoff = $i === $last && $i > 0 ? $anchor->subHours($rules['tiers'][$i - 1]['days'] * 24) : $cutoff;
            $result[] = [...$tier,
                'cutoff_at' => $cutoff->toIso8601String(),
                'cutoff_local' => $cutoff->setTimezone(self::TIMEZONE)->format('D, j M Y H:i T'),
                'display_cutoff_at' => $displayCutoff->toIso8601String(),
                'display_cutoff_local' => $displayCutoff->setTimezone(self::TIMEZONE)->format('D, j M Y H:i T'),
                'tone' => $tier['refund_bps'] === 10000 ? 'full_refund' : ($tier['refund_bps'] > 0 ? 'partial_refund' : 'non_refundable')];
        }

        return $result;
    }

    /**
     * Evaluate contractual refund and independent display urgency at a given instant.
     */

    public static function evaluate(array $rules, string $checkIn, CarbonImmutable $at, ?CarbonImmutable $bookedAt = null, string $time = self::CHECK_IN_TIME): array
    {
        $anchor = self::anchor($checkIn, $time);
        $timeline = self::timeline($rules, $checkIn, $time);
        $index = array_key_last($timeline);
        foreach ($timeline as $i => $tier) {
            if ($at->lt(CarbonImmutable::parse($tier['cutoff_at']))) {
                $index = $i;
                break;
            }
        }
        $reference = $bookedAt ?? $at;
        $eligible = $reference->lte($anchor->subHours($rules['grace_threshold_hours']));
        $graceEnds = $bookedAt?->addHours($rules['grace_hours']);
        if ($graceEnds && $graceEnds->gt($anchor)) {
            $graceEnds = $anchor;
        }
        $active = $eligible && $rules['grace_hours'] > 0 && $graceEnds && $at->gte($bookedAt) && $at->lt($graceEnds) && $at->lt($anchor);
        // Display-only advancement. It must not change the actual contractual refund.
        $display = $index;
        $seconds = CarbonImmutable::parse($timeline[$index]['cutoff_at'])->getTimestamp() - $at->getTimestamp();
        if ($eligible && $rules['grace_hours'] > 0 && $timeline[$index]['refund_bps'] === 10000 && $seconds > 0 && $seconds <= $rules['grace_hours'] * 3600 && isset($timeline[$index + 1])) {
            $display = $index + 1;
        }
        $eligible = $eligible && $rules['grace_hours'] > 0;
        $graceVisible = $eligible && ($bookedAt !== null ? $active : ($timeline[$display]['refund_bps'] < 10000 || $seconds <= $rules['grace_hours'] * 3600));
        $displaySeconds = max(0, CarbonImmutable::parse($timeline[$display]['display_cutoff_at'])->getTimestamp() - $at->getTimestamp());
        $urgency = $display !== $index || $timeline[$display]['refund_bps'] === 0 || $displaySeconds === 0 ? 'none' : ($displaySeconds <= 3600 ? 'critical' : ($displaySeconds <= 86400 ? 'warning' : 'standard'));

        return [
            'refund_bps' => $at->gte($anchor) ? 0 : ($active ? 10000 : $timeline[$index]['refund_bps']),
            'tier' => $timeline[$index], 'display_tier' => $timeline[$display],
            'grace_eligible' => $eligible, 'grace_visible' => $graceVisible, 'grace_threshold_hours' => $rules['grace_threshold_hours'],
            'grace_active' => (bool) $active, 'grace_hours' => $rules['grace_hours'],
            'grace_ends_at' => $graceEnds?->toIso8601String(),
            'grace_ends_local' => $graceEnds?->setTimezone(self::TIMEZONE)->format('D, j M Y H:i T'),
            'evaluated_at' => $at->toIso8601String(),
            'check_in_local' => $anchor->setTimezone(self::TIMEZONE)->format('D, j M Y H:i T'),
            'urgency' => $urgency,
            'seconds_until_cutoff' => $displaySeconds,
            'timezone' => self::TIMEZONE,
            'check_in_at' => $anchor->toIso8601String(),
            'timeline' => array_map(fn ($t, $i) => [...$t,
                'status' => $i < $display ? 'Missed' : ($i === $display ? 'Active' : 'Future')], $timeline, array_keys($timeline)),
            'display_advanced' => $display !== $index,
        ];
    }
}
