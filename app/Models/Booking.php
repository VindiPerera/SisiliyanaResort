<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Booking extends Model
{
    /** Statuses that still occupy a room, a day-out place or a table. */
    public const ACTIVE = ['pending', 'confirmed', 'checked_in', 'checked_out'];

    /** What each status may move to. */
    public const NEXT = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['checked_in', 'no_show', 'cancelled'],
        'checked_in' => ['checked_out'],
        'checked_out' => [],
        'cancelled' => [],
        'no_show' => [],
    ];

    /** The booking price no longer counts once it is called off; fees added as charges still do. */
    public const CALLED_OFF = ['cancelled', 'no_show'];

    /** SQL for the same sums as bill() and paid(), for lists and totals across bookings. */
    public const BILL_SQL = "((case when bookings.status in ('cancelled','no_show') then 0 else cast(coalesce(bookings.total, 0) as signed) end)
        + (select coalesce(sum(c.amount), 0) from booking_charges c where c.booking_id = bookings.id and c.voided_at is null))";

    public const PAID_SQL = "(select coalesce(sum(case when p.kind = 'refund' then -p.amount else p.amount end), 0)
        from payments p where p.booking_id = bookings.id and p.voided_at is null)";

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d', 'hall_date' => 'date:Y-m-d'];
    }

    public function charges()
    {
        return $this->hasMany(BookingCharge::class)->orderBy('id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    /** What the guest owes in all, or null while no price is agreed. */
    public function bill(): ?int
    {
        $calledOff = in_array($this->status, self::CALLED_OFF, true);

        if (! $calledOff && $this->total === null) {
            return null;
        }

        return ($calledOff ? 0 : (int) $this->total) + (int) $this->charges()->whereNull('voided_at')->sum('amount');
    }

    /** Money received less money given back. */
    public function paid(): int
    {
        return (int) $this->payments()->whereNull('voided_at')->sum(DB::raw("case when kind = 'refund' then -amount else amount end"));
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }
}
