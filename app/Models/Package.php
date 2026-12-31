<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['includes' => 'array', 'event_date' => 'date:Y-m-d', 'is_published' => 'boolean'];
    }
}
