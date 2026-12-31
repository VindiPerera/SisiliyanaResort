<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(fn () => $this->withoutVite());

test('tests run on the real database engine', function () {
    expect(DB::connection()->getDriverName())->toBeIn(['mariadb', 'mysql'])
        ->and(DB::connection()->getDatabaseName())->toBe('sisiliyana_test');
});

test('pages render with the hotline and WhatsApp details', function (string $url, string $component) {
    $this->get($url)->assertOk()->assertInertia(fn (Page $page) => $page
        ->component($component)
        ->where('resort.phone', '071 884 2278')
        ->where('resort.tel', 'tel:+94718842278')
        ->where('resort.whatsapp', 'https://wa.me/94718842278'));
})->with([
    ['/', 'Home'],
    ['/account/manage', 'ComingSoon'],
    ['/styleguide', 'Styleguide/Site'],
    ['/styleguide/booking', 'Styleguide/Booking'],
    ['/styleguide/portal', 'Styleguide/Portal'],
]);

test('a missing page shows the branded 404', function () {
    $this->get('/nope')->assertNotFound()->assertInertia(fn (Page $page) => $page
        ->component('Error')
        ->where('status', 404)
        ->where('resort.phone', '071 884 2278'));
});
