<?php

use App\Models\Booking;
use App\Models\Package;
use App\Models\RoomType;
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
