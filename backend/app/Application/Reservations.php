<?php

namespace App\Application;

use App\Domain\Booking;
use App\Domain\InventorySchedule;
use App\Models\Property;
use App\Models\Reservation;
use Carbon\CarbonImmutable;

/**
 * Coordinate property operations for reservations.
 */

final class Reservations
{
    /**
     * Read direct and shared restrictions across the selected property.
     */

    public function inventorySchedule(Property $property, array $v)
    {
        abort_if(CarbonImmutable::parse($v['start_date'])->diffInDays(CarbonImmutable::parse($v['end_date'])) > 62, 422, 'Choose no more than 62 nights.');

        return InventorySchedule::project($property, $v['start_date'], $v['end_date'], Booking::clock());
    }

    /**
     * List active stays overlapping the requested half-open interval.
     */

    public function schedule(Property $property, array $v)
    {
        abort_if(CarbonImmutable::parse($v['start_date'])->diffInDays(CarbonImmutable::parse($v['end_date'])) > 62, 422, 'Choose no more than 62 nights.');

        return Reservation::atProperty($property)->where('check_in', '<', $v['end_date'])->where('check_out', '>', $v['start_date'])->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($h) => $h->where('status', 'held')->where('expires_at', '>', Booking::clock())))->orderBy('check_in')->get()->map(fn ($row) => Booking::state($row, Booking::clock()));
    }

    /**
     * Release a property reservation under its frozen cancellation contract.
     */

    public function cancelReservation(Property $property, string $id)
    {
        $row = Reservation::atProperty($property)->find($id);
        abort_unless($row, 404);

        return Booking::transition($row, 'cancel');
    }
}
