<?php

// Run by RaceTest in a separate PHP process: waits for the shared start time, then tries one booking.
[, $kind, $payload, $startAt] = $argv;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$data = json_decode(base64_decode($payload), true);
@time_sleep_until((float) $startAt);

try {
    if ($kind === 'confirm') {
        $app->make(App\Actions\ChangeStatus::class)(App\Models\Booking::findOrFail($data['id']), 'confirmed');
    } else {
        $app->make(App\Actions\CreateBooking::class)->{$kind}($data);
    }
    echo 'booked';
} catch (Illuminate\Validation\ValidationException) {
    echo 'refused';
}
