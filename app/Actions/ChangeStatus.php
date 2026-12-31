<?php

namespace App\Actions;

use App\Models\Booking;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeStatus
{
    public function __construct(private CreateBooking $create) {}

    public function __invoke(Booking $booking, string $status, ?string $reason = null): void
    {
        try {
            DB::transaction(function () use ($booking, $status, $reason) {
                $current = Booking::lockForUpdate()->findOrFail($booking->id);
                $from = $current->status;

                if (! in_array($status, $current->next(), true)) {
                    self::fail("A {$current->status} booking cannot become $status now.");
                }

                $changes = ['status' => $status];

                if ($current->type === 'wedding') {
                    $changes['hall_date'] = in_array($status, ['confirmed', 'checked_in', 'checked_out'], true) ? $current->date : null;
                }

                if ($current->type === 'room' && $status === 'checked_in') {
                    self::mustBeVacant($current);
                }

                if (in_array($status, Booking::CALLED_OFF, true)) {
                    DB::table('room_nights')->where('booking_id', $current->id)->delete();
                }

                if ($status === 'checked_out' && $current->type === 'room') {
                    self::vacate($current);
                }

                $current->update($changes);

                // Reinstating, or undoing a check-out, takes the places again if they are still free.
                if (in_array($from, ['cancelled', 'no_show', 'checked_out'], true)) {
                    $this->create->hold($current);
                }

                // The guest never left, so the room is not waiting for cleaning.
                if ($from === 'checked_out' && $current->type === 'room') {
                    DB::table('dirty_rooms')->where('room_type_id', $current->room_type_id)->whereIn('unit', $current->units())->delete();
                }

                $current->log('Status: '.str_replace('_', ' ', $from).' → '.str_replace('_', ' ', $status).($reason ? " ($reason)" : ''));
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            self::fail('Another wedding is already confirmed on this date.');
        }

        $booking->refresh();
    }

    /** A guest who has overstayed may still be in the room. */
    private static function mustBeVacant(Booking $booking): void
    {
        foreach ($booking->units() as $unit) {
            $occupant = Booking::where('status', 'checked_in')->where('room_type_id', $booking->room_type_id)->whereKeyNot($booking->id)->get()
                ->first(fn (Booking $other) => in_array($unit, $other->units(), true));

            if ($occupant) {
                self::fail("Room $unit is still occupied by {$occupant->reference}. Check them out or move one of the bookings.");
            }
        }
    }

    /** Frees the nights not slept, so an early departure can be sold again, and asks for cleaning. */
    private static function vacate(Booking $booking): void
    {
        $units = $booking->units();
        $booking->update(['room_units' => $units]);

        foreach ($units as $unit) {
            DB::table('dirty_rooms')->insertOrIgnore(['room_type_id' => $booking->room_type_id, 'unit' => $unit, 'since' => now()]);
        }

        DB::table('room_nights')->where('booking_id', $booking->id)->where('date', '>=', today()->toDateString())->delete();
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}
