<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_on' => 'date:Y-m-d', 'voided_at' => 'datetime', 'amount' => 'integer', 'bill_total' => 'integer', 'paid_to_date' => 'integer'];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function number(): string
    {
        return ($this->kind === 'refund' ? 'RFD-' : 'RCT-').str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
