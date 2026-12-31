<?php

use App\Actions\Billing;
use App\Actions\ChangeStatus;
use App\Actions\CreateBooking;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

// Run by RaceTest in a separate PHP process: waits for the shared start time, then tries one booking.
[, $kind, $payload, $startAt] = $argv;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$data = json_decode(base64_decode($payload), true);
@time_sleep_until((float) $startAt);

try {
    if ($kind === 'confirm') {
        $app->make(ChangeStatus::class)(Booking::findOrFail($data['id']), 'confirmed');
    } elseif ($kind === 'pay') {
        $app->make(Billing::class)->pay(Booking::findOrFail($data['id']), $data['payment'], User::findOrFail($data['user']));
    } elseif ($kind === 'move') {
        $app->make(CreateBooking::class)->room($data['details'], Booking::findOrFail($data['id']));
    } else {
        $app->make(CreateBooking::class)->{$kind}($data);
    }
    echo 'booked';
} catch (ValidationException) {
    echo 'refused';
}
