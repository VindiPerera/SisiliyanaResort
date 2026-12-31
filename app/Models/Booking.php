<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Booking extends Model
{
    /** Statuses that still occupy a room, a day-out place or a table. */
    public const ACTIVE = ['pending', 'confirmed', 'checked_in', 'checked_out'];

    /** What each status may move to. next() narrows this by type and date. */
    private const NEXT = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['checked_in', 'checked_out', 'no_show', 'cancelled'],
        'checked_in' => ['checked_out', 'confirmed'], // confirmed: undo a wrong check-in
        'checked_out' => ['checked_in'], // undo a wrong check-out
        'cancelled' => ['pending'],
        'no_show' => ['pending'],
    ];

    /** Statuses in which dates, room and numbers may still be changed. */
    public const EDITABLE = ['pending', 'confirmed', 'checked_in'];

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
        return ['date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d', 'hall_date' => 'date:Y-m-d', 'room_units' => 'array'];
    }

    public function next(): array
    {
        $arrives = in_array($this->type, ['room', 'dayout', 'pool'], true);
        $started = $this->date->lte(today());

        return array_values(array_filter(self::NEXT[$this->status], fn ($to) => match (true) {
            $to === 'no_show' => $started,
            $to === 'checked_in' && $this->status === 'confirmed' => $arrives && $started && ($this->end_date === null || $this->end_date->gte(today())),
            // Weddings and tables have no check-in: once the day comes they are marked completed.
            $to === 'checked_out' && $this->status === 'confirmed' => ! $arrives && $started,
            $to === 'checked_in' && $this->status === 'checked_out' => $arrives && ($this->end_date ?? $this->date)->gte(today()),
            default => true,
        }));
    }

    /** "2:00 pm to 4:00 pm" for a pool booking, otherwise the table time if there is one. */
    public function timeLabel(): ?string
    {
        if ($this->start_hour === null) {
            return $this->time;
        }

        return self::clock($this->start_hour).' to '.self::clock($this->start_hour + $this->hours);
    }

    public static function clock(int $hour): string
    {
        return (($hour + 11) % 12 + 1).':00 '.($hour % 24 < 12 ? 'am' : 'pm');
    }

    /** Room numbers held, as of the last night on record. */
    public function units(): array
    {
        $nights = DB::table('room_nights')->where('booking_id', $this->id)->get(['unit', 'date']);

        if ($nights->isEmpty()) {
            return $this->room_units ?? [];
        }

        return $nights->where('date', $nights->max('date'))->pluck('unit')->map(fn ($u) => (int) $u)->sort()->values()->all();
    }

    public function log(string $action): void
    {
        $this->events()->create(['user_id' => auth()->id(), 'action' => mb_substr($action, 0, 300)]);
    }

    public function events()
    {
        return $this->hasMany(BookingEvent::class)->latest('id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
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
