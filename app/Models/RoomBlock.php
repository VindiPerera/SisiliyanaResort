<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomBlock extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['from' => 'date:Y-m-d', 'to' => 'date:Y-m-d'];
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }
}
