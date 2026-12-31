<?php

namespace App\Actions;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Package;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The only way a booking is made or its dates, room or numbers are changed. Staff do both in the portal.
 * In each transaction the locking reads come first, so later reads see what other bookings committed.
 *
 * Passing $existing changes that booking; its own places do not count against it.
 * With $reprice false the agreed total is kept.
 */
class CreateBooking
{
    public function room(array $data, ?Booking $existing = null, bool $reprice = true): Booking
    {
        return DB::transaction(function () use ($data, $existing, $reprice) {
            $existing = self::lock($existing);
            $type = RoomType::lockForUpdate()->findOrFail($data['room_type_id']);
            $nights = self::nights($data['date'], $data['end_date']);

            $package = isset($data['package_id']) ? self::roomPackage($type, $data, count($nights)) : null;
            $price = $package ? $package->price : $type->price;
            $times = $package?->unit === 'per stay' ? 1 : count($nights);
            $total = $price === null ? null : $price * $times * $data['rooms'];

            $unit = $data['unit'] ?? null;
            unset($data['unit']);
            $booking = $this->save('room', $data + ['package_id' => null], $total, $existing, $reprice);
            $this->reserveRooms($booking, $type, $data, $unit);

            return $booking;
        }, attempts: 3);
    }

    public function dayout(array $data, ?Booking $existing = null, bool $reprice = true): Booking
    {
        // Outside the transaction, so the lock below always has a row to take.
        DB::table('dayout_days')->insertOrIgnore(['date' => $data['date']]);

        return DB::transaction(function () use ($data, $existing, $reprice) {
            $existing = self::lock($existing);
            DB::table('dayout_days')->where('date', $data['date'])->lockForUpdate()->first();

            $package = Package::whereIn('kind', ['dayout', 'special'])->findOrFail($data['package_id']);
            $this->requirePlaces($package, $data['date'], $data['guests'] + ($data['children'] ?? 0), $existing);

            // Prices are per unit: couple, adult or person. Child prices are agreed by phone.
            $units = $package->unit === 'per couple' ? (int) ceil($data['guests'] / 2) : $data['guests'];
            $total = $package->price === null || ($data['children'] ?? 0) > 0 ? null : $package->price * $units;

            return $this->save('dayout', $data, $total, $existing, $reprice);
        }, attempts: 3);
    }

    /**
     * The pool by the hour. A "per hour" rate hires the whole pool; "per person per hour" shares it.
     */
    public function pool(array $data, ?Booking $existing = null, bool $reprice = true): Booking
    {
        // The day's row is the lock for day-outs and the pool alike.
        DB::table('dayout_days')->insertOrIgnore(['date' => $data['date']]);

        return DB::transaction(function () use ($data, $existing, $reprice) {
            $existing = self::lock($existing);
            DB::table('dayout_days')->where('date', $data['date'])->lockForUpdate()->first();

            $package = Package::where('kind', 'pool')->findOrFail($data['package_id']);
            $this->requirePool($package, $data, $existing);

            $people = $data['guests'] + ($data['children'] ?? 0);
            $total = $package->price === null ? null
                : $package->price * $data['hours'] * ($package->unit === 'per hour' ? 1 : $people);

            return $this->save('pool', $data, $total, $existing, $reprice);
        }, attempts: 3);
    }

    /** A request only. The date is taken when staff confirm it (see ChangeStatus). */
    public function wedding(array $data, ?Booking $existing = null, bool $reprice = true): Booking
    {
        if (Booking::whereDate('hall_date', $data['date'])->when($existing, fn ($q) => $q->whereKeyNot($existing->id))->exists()) {
            self::fail('date', 'The hall is already booked on this date.');
        }

        $package = isset($data['package_id']) ? Package::where('kind', 'wedding')->findOrFail($data['package_id']) : null;

        // A confirmed wedding moves its hold on the hall with it.
        if ($existing?->hall_date) {
            $data['hall_date'] = $data['date'];
        }

        return $this->save('wedding', $data, $package?->price === null ? null : $package->price * $data['guests'], $existing, $reprice);
    }

    /** A request only. Staff seat the party and confirm. */
    public function table(array $data, ?Booking $existing = null, bool $reprice = true): Booking
    {
        return $this->save('table', $data, null, $existing, $reprice);
    }

    /** Takes the places again for a booking that had given them up. Call inside a transaction. */
    public function hold(Booking $booking): void
    {
        if ($booking->type === 'room') {
            $type = RoomType::lockForUpdate()->findOrFail($booking->room_type_id);
            $this->reserveRooms($booking, $type, [
                'date' => $booking->date->toDateString(), 'end_date' => $booking->end_date->toDateString(),
                'rooms' => $booking->rooms, 'guests' => $booking->guests, 'children' => $booking->children,
            ]);
        } elseif ($booking->type === 'dayout') {
            DB::table('dayout_days')->where('date', $booking->date->toDateString())->lockForUpdate()->first();
            $this->requirePlaces($booking->package, $booking->date->toDateString(), $booking->guests + $booking->children, $booking);
        } elseif ($booking->type === 'pool') {
            DB::table('dayout_days')->where('date', $booking->date->toDateString())->lockForUpdate()->first();
            $this->requirePool($booking->package, ['date' => $booking->date->toDateString()] + $booking->only('start_hour', 'hours', 'guests', 'children'), $booking);
        }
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

    private function reserveRooms(Booking $booking, RoomType $type, array $data, ?int $unit = null): void
    {
        if ($type->sleeps * $data['rooms'] < $data['guests'] + ($data['children'] ?? 0)) {
            self::fail('guests', "A {$type->name} sleeps {$type->sleeps}. Add another room.");
        }

        // A guest already in the house keeps the record of the nights slept.
        $from = $booking->status === 'checked_in' ? max($data['date'], today()->toDateString()) : $data['date'];
        $nights = self::nights($from, $data['end_date']);
        $held = DB::table('room_nights')->where('booking_id', $booking->id);
        $previous = (clone $held)->pluck('unit')->unique()->all() ?: ($booking->room_units ?? []);
        // Otherwise every old night goes, including any before the new start date.
        (clone $held)->when($booking->status === 'checked_in', fn ($q) => $q->where('date', '>=', $from))->delete();

        $free = self::freeUnits($type, $nights, lock: true);

        if ($unit !== null) {
            if (! in_array($unit, $free, true)) {
                self::fail('unit', "Room $unit is not free on these dates.");
            }
            $free = [$unit];
        } else {
            // Stay in the same room where possible.
            $free = array_merge(array_intersect($free, $previous), array_diff($free, $previous));
        }

        if (count($free) < $data['rooms']) {
            self::fail('rooms', 'Sold out on these dates. Try other dates or call us.');
        }

        foreach (array_slice($free, 0, $data['rooms']) as $number) {
            foreach ($nights as $night) {
                DB::table('room_nights')->insert(['booking_id' => $booking->id, 'room_type_id' => $type->id, 'unit' => $number, 'date' => $night]);
            }
        }
    }

    private function requirePlaces(Package $package, string $date, int $people, ?Booking $except): void
    {
        $taken = fn () => Booking::where('type', 'dayout')->whereDate('date', $date)->whereIn('status', Booking::ACTIVE)
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))->lockForUpdate();
        $left = min(
            config('booking.dayout_daily_capacity') - $taken()->sum(DB::raw('guests + children')),
            ($package->capacity ?? PHP_INT_MAX) - $taken()->where('package_id', $package->id)->sum(DB::raw('guests + children')),
        );

        if ($people > $left) {
            self::fail('guests', $left > 0 ? "Only $left places left on this date." : 'This date is full. Try another date or call us.');
        }
    }

    private function requirePool(Package $package, array $data, ?Booking $except): void
    {
        $start = (int) $data['start_hour'];
        $end = $start + $data['hours'];
        $people = $data['guests'] + ($data['children'] ?? 0);
        $limit = min(config('booking.pool_capacity'), $package->capacity ?? PHP_INT_MAX);

        if ($start < config('booking.pool_open') || $end > config('booking.pool_close')) {
            self::fail('hours', 'The pool is open '.Booking::clock(config('booking.pool_open')).' to '.Booking::clock(config('booking.pool_close')).'.');
        }

        $others = Booking::where('type', 'pool')->whereDate('date', $data['date'])->whereIn('status', Booking::ACTIVE)
            ->where('start_hour', '<', $end)->whereRaw('start_hour + hours > ?', [$start])
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))->lockForUpdate()->get();

        if ($others->isNotEmpty() && ($package->unit === 'per hour' || $others->contains(fn (Booking $b) => $b->package->unit === 'per hour'))) {
            self::fail('start_hour', 'The pool is already booked: '.$others->map->timeLabel()->join(', ').'.');
        }

        // Counted hour by hour, so bookings that do not meet each other are not added together.
        for ($hour = $start; $hour < $end; $hour++) {
            $there = $others->filter(fn (Booking $b) => $b->start_hour <= $hour && $b->start_hour + $b->hours > $hour)->sum(fn (Booking $b) => $b->guests + $b->children);

            if ($there + $people > $limit) {
                self::fail('guests', $limit > $there ? 'Only '.($limit - $there).' places left at '.Booking::clock($hour).'.' : 'The pool is full at '.Booking::clock($hour).'.');
            }
        }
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

    private static function lock(?Booking $booking): ?Booking
    {
        return $booking ? Booking::lockForUpdate()->findOrFail($booking->id) : null;
    }

    private function save(string $type, array $data, ?int $total, ?Booking $existing, bool $reprice): Booking
    {
        $data['customer_id'] = Customer::forBooking($data)->id;

        if ($existing) {
            // Correcting a name or a date of the same length must not undo an agreed price.
            $reprice = $reprice && self::changesPrice($type, $existing, $data);
            // An edit that yields no price never wipes an agreed one.
            $existing->update($data + ($reprice && $total !== null ? ['total' => $total] : []));

            return $existing;
        }

        return Booking::create($data + [
            'type' => $type,
            'reference' => 'SSR-'.Str::upper(Str::random(6)),
            'status' => 'pending',
            'source' => 'staff',
            'total' => $total,
        ]);
    }

    /** Whether something the price is worked out from differs from the booking as it stands. */
    private static function changesPrice(string $type, Booking $booking, array $data): bool
    {
        $after = (clone $booking)->fill($data);
        $nights = fn (Booking $b) => $b->end_date ? $b->date->diffInDays($b->end_date) : 0;

        return $after->isDirty(match ($type) {
            'room' => ['room_type_id', 'package_id', 'rooms'],
            'dayout' => ['package_id', 'guests', 'children'],
            'pool' => ['package_id', 'guests', 'children', 'hours'],
            'wedding' => ['package_id', 'guests'],
            default => [],
        }) || $nights($after) !== $nights($booking);
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
