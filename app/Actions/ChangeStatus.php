<?php

namespace App\Actions;

use App\Models\Booking;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeStatus
{
    public function __invoke(Booking $booking, string $status): void
    {
        try {
            DB::transaction(function () use ($booking, $status) {
                $current = Booking::lockForUpdate()->findOrFail($booking->id);

                if (! in_array($status, Booking::NEXT[$current->status], true)) {
                    throw ValidationException::withMessages(['status' => "A {$current->status} booking cannot become $status."]);
                }

                $changes = ['status' => $status];

                if ($current->type === 'wedding') {
                    $changes['hall_date'] = $status === 'confirmed' || $status === 'checked_in' || $status === 'checked_out' ? $current->date : null;
                }

                if (in_array($status, ['cancelled', 'no_show'], true)) {
                    DB::table('room_nights')->where('booking_id', $current->id)->delete();
                }

                $current->update($changes);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['status' => 'Another wedding is already confirmed on this date.']);
        }

        $booking->refresh();
    }
}
