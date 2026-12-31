<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['includes' => 'array', 'event_date' => 'date:Y-m-d', 'is_published' => 'boolean', 'photos' => 'array', 'valid_from' => 'date:Y-m-d', 'valid_to' => 'date:Y-m-d'];
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    /** On the website: published, and neither past its validity nor, for a special, past its day. */
    public function scopeOnSite($query)
    {
        $today = today()->toDateString();

        return $query->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $today))
            ->where(fn ($q) => $q->whereNull('event_date')->orWhereDate('event_date', '>=', $today))
            ->where(fn ($q) => $q->whereNull('room_type_id')->orWhereHas('roomType', fn ($r) => $r->where('is_published', true)));
    }
}
