<?php

use App\Actions\CreateBooking;
use App\Models\Booking;
use App\Models\Package;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Symfony\Component\Process\Process;
use Tests\TestCase;

// Real commits are needed here, so these tests cannot run inside a rolled-back transaction.
uses(TestCase::class, DatabaseTruncation::class);

beforeEach(fn () => $this->seed());

/** Starts one process per attempt at the same moment and returns their outcomes, sorted. */
function race(array ...$attempts): array
{
    $startAt = microtime(true) + 2.5;
    $processes = array_map(function (array $attempt) use ($startAt) {
        [$kind, $data] = $attempt;
        $process = new Process([PHP_BINARY, __DIR__.'/race.php', $kind, base64_encode(json_encode($data)), (string) $startAt], base_path(), [
            'APP_ENV' => 'testing', 'DB_DATABASE' => config('database.connections.mariadb.database'),
        ]);
        $process->start();

        return $process;
    }, $attempts);

    $results = array_map(function (Process $process) {
        $process->wait();

        return $process->getOutput().$process->getErrorOutput();
    }, $processes);
    sort($results);

    return $results;
}

$guest = ['name' => 'Racer', 'phone' => '0771234567', 'status' => 'pending'];

test('two people cannot both get the last room', function () {
    $data = ['room_type_id' => RoomType::value('id'), 'date' => '2030-05-01', 'end_date' => '2030-05-03', 'rooms' => 1, 'guests' => 2, 'name' => 'Racer', 'phone' => '0771234567'];

    expect(race(['room', $data], ['room', $data]))->toBe(['booked', 'refused'])
        ->and(Booking::count())->toBe(1);
});

test('two people cannot both get the last day-out places', function () {
    $data = ['package_id' => Package::where('name', 'Family day-out')->value('id'), 'date' => '2030-05-01', 'guests' => 25, 'name' => 'Racer', 'phone' => '0771234567'];

    expect(race(['dayout', $data], ['dayout', $data]))->toBe(['booked', 'refused'])
        ->and(Booking::count())->toBe(1);
});

test('two staff cannot confirm weddings on the same date', function () {
    $make = fn () => Booking::create(['type' => 'wedding', 'reference' => 'SSR-'.fake()->unique()->numerify('######'), 'status' => 'pending', 'source' => 'staff', 'date' => '2030-05-01', 'guests' => 100, 'name' => 'Racer', 'phone' => '0771234567']);

    expect(race(['confirm', ['id' => $make()->id]], ['confirm', ['id' => $make()->id]]))->toBe(['booked', 'refused'])
        ->and(Booking::where('status', 'confirmed')->count())->toBe(1);
});

test('two desks cannot both collect the same balance', function () {
    $booking = Booking::create(['type' => 'room', 'reference' => 'SSR-PAY001', 'status' => 'confirmed', 'source' => 'staff', 'date' => '2030-05-01', 'end_date' => '2030-05-02', 'guests' => 2, 'name' => 'Racer', 'phone' => '0771234567', 'total' => 1000]);
    $data = ['id' => $booking->id, 'user' => User::value('id'), 'payment' => ['kind' => 'payment', 'method' => 'cash', 'amount' => 1000, 'paid_on' => today()->toDateString()]];

    expect(race(['pay', $data], ['pay', $data]))->toBe(['booked', 'refused'])
        ->and($booking->paid())->toBe(1000);
});

test('a date change and a new booking cannot both take the last room', function () {
    $room = RoomType::first();
    $data = ['room_type_id' => $room->id, 'date' => '2030-05-01', 'end_date' => '2030-05-03', 'rooms' => 1, 'guests' => 2, 'name' => 'Racer', 'phone' => '0771234567'];
    $existing = app(CreateBooking::class)->room(['date' => '2030-06-01', 'end_date' => '2030-06-03', 'phone' => '0712223333'] + $data);

    expect(race(['move', ['id' => $existing->id, 'details' => $data]], ['room', $data]))->toBe(['booked', 'refused']);
});

test('two desks cannot both hire the pool for the same hour', function () {
    $rate = Package::create(['kind' => 'pool', 'name' => 'Private', 'text' => 'x', 'unit' => 'per hour', 'price' => 100]);
    $data = ['package_id' => $rate->id, 'date' => '2030-05-01', 'start_hour' => 10, 'hours' => 2, 'guests' => 2, 'name' => 'Racer', 'phone' => '0771234567'];

    expect(race(['pool', $data], ['pool', $data]))->toBe(['booked', 'refused'])
        ->and(Booking::count())->toBe(1);
});
