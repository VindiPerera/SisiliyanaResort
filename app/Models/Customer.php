<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['id_number' => 'encrypted'];
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /** One form for every way of typing a Sri Lankan number. */
    public static function key(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return str_starts_with($digits, '0') ? '94'.substr($digits, 1) : $digits;
    }

    /** The record for this mobile number, made on its first booking. Saved details are not overwritten. */
    public static function forBooking(array $data): self
    {
        $customer = self::createOrFirst(['phone_key' => self::key($data['phone'])], ['name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null]);

        if (! $customer->email && ! empty($data['email'])) {
            $customer->update(['email' => $data['email']]);
        }

        return $customer;
    }
}
