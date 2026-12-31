<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomType extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tags' => 'array', 'amenities' => 'array', 'photos' => 'array', 'is_published' => 'boolean'];
    }
}
