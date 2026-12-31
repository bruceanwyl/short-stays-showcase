<?php

declare(strict_types=1);

namespace App\Domain;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Validate commercial settings before materializing nightly rates.
 */

final class PricingRules
{
    /**
     * Check the structure and consistency of the submitted rules.
     */

    public static function validate(array $c): array
    {
        $types = 'fixed,percentage_up,percentage_down,value_up,value_down';
        // Preserve compatibility with pre-window pricing payloads.
        $c += ['max_advance_booking_days' => 365,
            'bookable_until_date' => null,
            'base_rates' => null,
            'check_out_time' => '11:00',
            'address' => '12 Fictional Garden Lane',
            'locality' => 'Alder Bay, Thailand (fictional)',
            'sleeping_spaces' => [],
            'amenities' => []];
        $rules = ['basis' => 'required|in:per_room,per_guest',
            'included_guests' => 'required|integer|min:1|max:50',
            'max_guests' => 'nullable|integer|min:1|max:50|gte:included_guests',
            'extra_guest_cents' => 'required|integer|min:0|max:1000000',
            'deposit_mode' => 'required|in:none,offline,charge_and_refund',
            'deposit_cents' => 'required|integer|min:0|max:10000000',
            'cutoff' => 'required|date_format:H:i',
            'check_in_time' => 'required|date_format:H:i',
            'check_out_time' => 'required|date_format:H:i',
            'address' => 'required|string|max:250',
            'locality' => 'required|string|max:150',
            'amenities' => 'present|array|max:20',
            'amenities.*' => 'required|string|max:60|distinct',
            'sleeping_spaces' => 'present|array|max:12',
            'sleeping_spaces.*.name' => 'required|string|max:60',
            'sleeping_spaces.*.beds' => 'required|array|min:1|max:8',
            'sleeping_spaces.*.beds.*.type' => 'required|in:king,queen,double,single,bunk,sofa',
            'sleeping_spaces.*.beds.*.quantity' => 'required|integer|min:1|max:10',
            'redact_address' => 'required|boolean',
            'max_advance_booking_days' => 'required|integer|min:1|max:1095',
            'bookable_until_date' => 'nullable|date_format:Y-m-d',
            'base_rates' => 'nullable|array|max:50',
            'base_rates.*.start_date' => 'required|date_format:Y-m-d|distinct',
            'base_rates.*.nightly_cents' => 'required|integer|min:100|max:10000000',
            'base_rates.*.extra_guest_cents' => 'required|integer|min:0|max:1000000',
            'base_rates.*.included_guests' => 'required|integer|min:1|max:50',
            'base_rates.*.min_stay' => 'required|integer|min:1|max:30',
            'base_rates.*.max_stay' => 'required|integer|min:1|max:30',
            'dow' => 'present|array|max:7',
            'seasons' => 'present|array|max:50',
            'overrides' => 'present|array|max:366',
            'overrides.*.date' => 'required|date_format:Y-m-d',
            'overrides.*.cents' => 'required|integer|min:0|max:10000000',
            'addons' => 'present|array|max:20',
            'addons.*.id' => 'required|string|max:50|distinct',
            'addons.*.name' => 'required|string|max:100',
            'addons.*.type' => 'required|in:per_stay,per_night,per_person,per_person_night,percentage',
            'addons.*.value' => 'required|integer|min:0|max:10000000',
            'addons.*.mandatory' => 'required|boolean',
            'addons.*.pay_at_property' => 'required|boolean'];
        foreach (['dow', 'seasons'] as $k) {
            $rules += ["$k.*.days" => 'required|array|min:1|max:7', "$k.*.days.*" => 'integer|min:1|max:7', "$k.*.type" => "required|in:$types", "$k.*.value" => 'required|integer|min:0|max:10000000', "$k.*.extra_type" => "required|in:$types", "$k.*.extra_value" => 'required|integer|min:0|max:10000000', "$k.*.min_stay" => 'nullable|integer|min:1|max:30', "$k.*.max_stay" => 'nullable|integer|min:1|max:30', "$k.*.policy_id" => 'nullable|uuid|exists:cancellation_policies,id'];
        }
        $rules += ['seasons.*.closed_to_arrival' => 'sometimes|boolean',
            'seasons.*.closed_to_departure' => 'sometimes|boolean',
            'overrides.*.closed_to_arrival' => 'sometimes|boolean',
            'overrides.*.closed_to_departure' => 'sometimes|boolean',
            'seasons.*.name' => 'required|string|max:100',
            'seasons.*.start' => 'required|date_format:Y-m-d',
            'seasons.*.end' => 'required|date_format:Y-m-d'];
        $c = Validator::make($c, $rules)->validate();
        foreach ($c['seasons'] as $s) {
            if ($s['end'] < $s['start']) {
                throw ValidationException::withMessages(['seasons' => 'Season end must follow start.']);
            }
        }
        foreach (['seasons', 'dow'] as $k) {
            foreach ($c[$k] as $s) {
                foreach (['', 'extra_'] as $prefix) {
                    if (str_starts_with($s[$prefix.'type'], 'percentage') && $s[$prefix.'value'] > 10000) {
                        throw ValidationException::withMessages([$k => 'Percentage adjustments cannot exceed 100%.']);
                    }
                }
            }
        }
        foreach ($c['sleeping_spaces'] as $space) {
            if (count(array_unique(array_column($space['beds'], 'type'))) !== count($space['beds'])) {
                throw ValidationException::withMessages(['sleeping_spaces' => 'Use one line per bed type within each sleeping space.']);
            }
        }
        foreach ($c['base_rates'] ?? [] as $b) {
            if ($b['max_stay'] < $b['min_stay'] || ($c['max_guests'] !== null && $b['included_guests'] > $c['max_guests'])) {
                throw ValidationException::withMessages(['base_rates' => 'Each effective rate needs valid stay and guest limits.']);
            }
        }
        if (is_array($c['base_rates'])) {
            usort($c['base_rates'], fn ($a, $b) => strcmp($a['start_date'], $b['start_date']));
        }

        return $c;
    }
}
