<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingCharge extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['voided_at' => 'datetime', 'amount' => 'integer', 'unit_price' => 'integer'];
    }
}
