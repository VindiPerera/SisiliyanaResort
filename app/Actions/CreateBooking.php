<?php

namespace App\Actions;

use App\Models\Booking;
use App\Models\Package;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The only way a booking is made. Staff enter bookings in the portal; the website only shows content.
 * In each transaction the locking read comes first, so later reads see what other bookings committed.
 */
class CreateBooking
{
    public function room(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            $type = RoomType::lockForUpdate()->findOrFail($data['room_type_id']);
            $nights = self::nights($data['date'], $data['end_date']);
            $free = self::freeUnits($type, $nights, lock: true);

            if (count($free) < $data['rooms']) {
                self::fail('rooms', 'Sold out on these dates. Try other dates or call us.');
            }

            if ($type->sleeps * $data['rooms'] < $data['guests'] + ($data['children'] ?? 0)) {
                self::fail('guests', "A {$type->name} sleeps {$type->sleeps}. Add another room.");
            }

            $package = isset($data['package_id']) ? self::roomPackage($type, $data, count($nights)) : null;
            $price = $package ? $package->price : $type->price;
            $times = $package?->unit === 'per stay' ? 1 : count($nights);

            $booking = $this->save('room', $data, $price === null ? null : $price * $times * $data['rooms']);

            foreach (array_slice($free, 0, $data['rooms']) as $unit) {
                foreach ($nights as $night) {
                    DB::table('room_nights')->insert(['booking_id' => $booking->id, 'room_type_id' => $type->id, 'unit' => $unit, 'date' => $night]);
                }
            }

            return $booking;
        }, attempts: 3);
    }

    public function dayout(array $data): Booking
    {
        // Outside the transaction, so the lock below always has a row to take.
        DB::table('dayout_days')->insertOrIgnore(['date' => $data['date']]);

        return DB::transaction(function () use ($data) {
            DB::table('dayout_days')->where('date', $data['date'])->lockForUpdate()->first();

            $package = Package::whereIn('kind', ['dayout', 'special'])->findOrFail($data['package_id']);
            $people = $data['guests'] + ($data['children'] ?? 0);
            $taken = fn () => Booking::where('type', 'dayout')->whereDate('date', $data['date'])->whereIn('status', Booking::ACTIVE)->lockForUpdate();
            $left = min(
                config('booking.dayout_daily_capacity') - $taken()->sum(DB::raw('guests + children')),
                ($package->capacity ?? PHP_INT_MAX) - $taken()->where('package_id', $package->id)->sum(DB::raw('guests + children')),
            );

            if ($people > $left) {
                self::fail('guests', $left > 0 ? "Only $left places left on this date." : 'This date is full. Try another date or call us.');
            }

            // Prices are per unit: couple, adult or person. Child prices are agreed by phone.
            $units = $package->unit === 'per couple' ? (int) ceil($data['guests'] / 2) : $data['guests'];
            $total = $package->price === null || ($data['children'] ?? 0) > 0 ? null : $package->price * $units;

            return $this->save('dayout', $data, $total);
        }, attempts: 3);
    }

    /** A request only. The date is taken when staff confirm it (see ChangeStatus). */
    public function wedding(array $data): Booking
    {
        if (Booking::whereDate('hall_date', $data['date'])->exists()) {
            self::fail('date', 'The hall is already booked on this date.');
        }

        $package = isset($data['package_id']) ? Package::where('kind', 'wedding')->findOrFail($data['package_id']) : null;

        return $this->save('wedding', $data, $package?->price === null ? null : $package->price * $data['guests']);
    }

    /** A request only. Staff seat the party and confirm. */
    public function table(array $data): Booking
    {
        return $this->save('table', $data, null);
    }

    private static function roomPackage(RoomType $type, array $data, int $nights): Package
    {
        $package = Package::where('kind', 'room')->where('room_type_id', $type->id)->find($data['package_id'])
            ?? self::fail('package_id', 'That package is not for this room.');

        if (($package->valid_from && $data['date'] < $package->valid_from->toDateString()) || ($package->valid_to && $data['date'] > $package->valid_to->toDateString())) {
            self::fail('package_id', 'This package is not offered on that date.');
        }

        if ($package->min_nights && $nights < $package->min_nights) {
            self::fail('end_date', "This package needs at least {$package->min_nights} nights.");
        }

        if ($package->max_guests && $package->max_guests * $data['rooms'] < $data['guests'] + ($data['children'] ?? 0)) {
            self::fail('guests', "This package is for {$package->max_guests} guests a room.");
        }

        return $package;
    }

    /** Room numbers (1..quantity) that are free for every one of the nights. */
    public static function freeUnits(RoomType $type, array $nights, bool $lock = false): array
    {
        $taken = DB::table('room_nights')->where('room_type_id', $type->id)->whereIn('date', $nights)
            ->when($lock, fn ($q) => $q->lockForUpdate())->pluck('unit')->all();

        return array_values(array_diff($type->quantity > 0 ? range(1, $type->quantity) : [], $taken));
    }

    /** Dates slept: check-in up to, not including, check-out. */
    public static function nights(string $from, string $to): array
    {
        $nights = [];

        for ($day = CarbonImmutable::parse($from); $day->lt(CarbonImmutable::parse($to)); $day = $day->addDay()) {
            $nights[] = $day->toDateString();
        }

        return $nights;
    }

    private function save(string $type, array $data, ?int $total): Booking
    {
        return Booking::create($data + [
            'type' => $type,
            'reference' => 'SSR-'.Str::upper(Str::random(6)),
            'status' => 'pending',
            'source' => 'staff',
            'total' => $total,
        ]);
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
