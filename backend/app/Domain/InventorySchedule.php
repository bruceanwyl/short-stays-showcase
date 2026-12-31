<?php

declare(strict_types=1);

namespace App\Domain;

use App\Models\Property;
use App\Models\Reservation;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * A sellable-inventory projection of shared capacity. A slot is not a physical
 * room assignment: products that share stock must never inherit one another's
 * reservation status. Direct bookings occupy product slots; remaining slots
 * are available only while enough tokens remain for that offering.
 */

final class InventorySchedule
{
    /**
     * Lay direct stays into lanes before marking competing slots unavailable.
     */

    public static function project(Property $property, string $from, string $to, CarbonImmutable $now): array
    {
        $dates = [];
        for ($d = CarbonImmutable::parse($from); $d->toDateString() < $to; $d = $d->addDay()) {
            $dates[] = $d->toDateString();
        }

        return DB::transaction(function () use ($property, $dates, $from, $to, $now) {
            $pools = ResourcePool::atProperty($property)->orderBy('id')->get();
            $rooms = RoomType::atProperty($property)->orderBy('id')->get()->groupBy('resource_pool_id');
            // Use the same hold expiry and interval semantics as Booking::capacity.
            $all = Reservation::atProperty($property)->where('check_in', '<', $to)->where('check_out', '>', $from)
                ->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($h) => $h->where('status', 'held')->where('expires_at', '>', $now)))
                ->orderBy('check_in')->orderByRaw("CASE WHEN status = 'confirmed' THEN 0 ELSE 1 END")->orderBy('created_at')->orderBy('id')->get();
            $poolBookings = $all->groupBy('resource_pool_id');
            $groups = [];
            foreach ($pools as $pool) {
                $listings = $rooms->get($pool->id, collect());
                if ($listings->isEmpty()) {
                    continue;
                }
                $reservations = $poolBookings->get($pool->id, collect());
                $capacity = Booking::capacity($pool->id, $dates, $now);
                $rows = [];
                foreach ($listings as $room) {
                    $tokens = (int) $room->tokens_required;
                    $slotCount = intdiv((int) $pool->capacity, $tokens);
                    $direct = $reservations->where('room_type_id', $room->id)->values();
                    // Interval coloring keeps each direct booking on one slot for
                    // its entire visible stay. Extra historic lanes (if capacity
                    // was reduced since that date) remain visible, not saleable.
                    $lanes = array_fill(0, $slotCount, []);
                    foreach ($direct as $booking) {
                        $index = null;
                        foreach ($lanes as $i => $lane) {
                            $last = end($lane);
                            if (! $last || $last->check_out <= $booking->check_in) {
                                $index = $i;
                                break;
                            }
                        }
                        if ($index === null) {
                            $index = count($lanes);
                            $lanes[] = [];
                        }
                        $lanes[$index][] = $booking;
                    }
                    foreach ($lanes as $i => $lane) {
                        $rows[] = ['id' => $room->id.':'.($i + 1), 'room_type_id' => $room->id, 'name' => $room->name,
                            'label' => count($lanes) > 1 ? $room->name.' '.($i + 1) : $room->name,
                            'slot' => $i + 1, 'tokens_required' => $tokens, 'published' => (bool) $room->published,
                            'historical' => $i >= $slotCount, 'days' => []];
                    }
                    $start = count($rows) - count($lanes);
                    foreach ($capacity as $day) {
                        $date = $day['night'];
                        $directTokens = 0;
                        $occupied = [];
                        foreach ($lanes as $i => $lane) {
                            foreach ($lane as $booking) {
                                if ($booking->check_in <= $date && $date < $booking->check_out) {
                                    $occupied[$i] = $booking;
                                    $directTokens += (int) $booking->tokens;
                                    break;
                                }
                            }
                        }
                        $other = max(0, (int) $day['held'] + (int) $day['confirmed'] - $directTokens);
                        $available = intdiv((int) $day['available'], $tokens);
                        foreach ($lanes as $i => $lane) {
                            $cell = ['date' => $date,
                                'status' => 'available',
                                'reservation_reference' => null,
                                'reservation_id' => null,
                                'reason' => null,
                                'pool_available_tokens' => (int) $day['available']];
                            if (isset($occupied[$i])) {
                                $b = $occupied[$i];
                                $cell['status'] = $b->status;
                                $cell['reservation_reference'] = $b->reference;
                                $cell['reservation_id'] = $b->id;
                                $cell['reason'] = $room->name.' directly '.$b->status.' ('.$b->tokens.' tokens)';
                            } elseif ($i >= $slotCount) {
                                $cell['status'] = 'historical';
                                $cell['reason'] = 'Historical capacity slot, not current inventory.';
                            } elseif ($available > 0) {
                                $available--;
                            } else {
                                $cell['status'] = $day['blocked'] > 0 ? ($other > 0 ? 'shared_maintenance' : 'maintenance') : 'shared';
                                $cell['reason'] = ($other > 0 ? 'Other offerings consume '.$other.' token(s). ' : '').($day['blocked'] > 0 ? 'Maintenance blocks '.$day['blocked'].' token(s). ' : '').'Requires '.$tokens.'; '.$day['available'].' shared token(s) remain. No direct booking on this slot.';
                            }
                            $rows[$start + $i]['days'][] = $cell;
                        }
                    }
                }
                $groups[] = ['id' => $pool->id,
                    'name' => $pool->name,
                    'capacity' => (int) $pool->capacity,
                    'days' => $capacity,
                    'rows' => $rows];
            }

            return ['start_date' => $from, 'end_date' => $to, 'server_now' => $now->toIso8601String(), 'pools' => $groups,
                'reservations' => $all->map(fn ($r) => Booking::state($r, $now))->values()];
        });
    }
}
