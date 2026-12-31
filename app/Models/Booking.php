<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d', 'hall_date' => 'date:Y-m-d'];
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
