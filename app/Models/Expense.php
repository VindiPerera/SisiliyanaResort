<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['spent_on' => 'date:Y-m-d', 'voided_at' => 'datetime', 'amount' => 'integer'];
    }
}
