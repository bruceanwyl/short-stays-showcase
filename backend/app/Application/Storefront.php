<?php

namespace App\Application;

use App\Domain\Booking;
use App\Domain\Quotation;
use App\Models\Property;

/**
 * Coordinate property operations for storefront.
 */

final class Storefront
{
    /**
     * Expose only published rooms from the selected property.
     */

    public function listings(Property $property)
    {
        return $property->rooms()->where('published', true)->orderBy('room_types.id')->get();
    }

    /**
     * Show live capacity and prices for a published listing.
     */

    public function calendar(Property $property, array $d)
    {
        abort_unless($property->rooms()->whereKey($d['room_id'])->where('published', true)->exists(), 404);

        return Booking::calendar($d['room_id'], $d['start_date'], $d['end_date'], Booking::clock());
    }

    /**
     * Calculate eligible offers for the chosen dates and guest count.
     */

    public function quote(Property $property, array $d)
    {
        abort_unless($property->rooms()->whereKey($d['room_id'])->where('published', true)->exists(), 404);

        return Quotation::offers($d['room_id'], $d['check_in'], $d['check_out'], Booking::clock(), $d['guests'] ?? null, $d['addons'] ?? []);
    }

    /**
     * Lock the pool and reprice before issuing a short-lived guest capability.
     */

    public function hold(Property $property, array $d)
    {
        abort_unless($property->rooms()->whereKey($d['room_id'])->where('published', true)->exists(), 404);

        return Booking::hold($d['room_id'], $d['rate_plan_id'], $d['check_in'], $d['check_out'], $d['revision_id'], $d['total_cents'], $d['guests'] ?? null, $d['addons'] ?? []);
    }

    /**
     * Read the guest’s reservation using the property-bound capability.
     */

    public function reservation(Property $property, string $token)
    {
        return Booking::state(Booking::byToken($token, $property), Booking::clock());
    }

    /**
     * Confirm the held booking if its deadline has not passed.
     */

    public function confirm(Property $property, string $token)
    {
        return Booking::transition(Booking::byToken($token, $property), 'confirm');
    }

    /**
     * Release the guest booking under the original terms.
     */

    public function cancel(Property $property, string $token)
    {
        return Booking::transition(Booking::byToken($token, $property), 'cancel');
    }
}
