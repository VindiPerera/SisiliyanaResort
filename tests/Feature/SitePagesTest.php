<?php

use App\Models\ContactClick;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->withoutVite();
    $this->seed();
});

test('every public page renders', function (string $url, string $component) {
    $this->get($url)->assertOk()->assertInertia(fn (Page $page) => $page->component($component));
})->with([
    ['/rooms', 'Rooms'], ['/rooms/king-suite', 'RoomDetail'], ['/restaurant', 'Restaurant'], ['/day-out', 'DayOut'],
    ['/wedding-hall', 'Wedding'], ['/offers', 'Offers'], ['/gallery', 'Gallery'], ['/about', 'About'],
    ['/contact', 'Contact'], ['/faq', 'Faq'],
]);

test('an unknown room is a 404', function () {
    $this->get('/rooms/penthouse')->assertNotFound();
});

test('content has no unfilled placeholders and no invented prices', function () {
    $json = json_encode(config('content'));

    expect($json)->not->toMatch('/\[(rate|price|time|n|x|offer|age)\]/');

    foreach (['rooms', 'dayouts', 'weddings'] as $key) {
        expect(array_column(config("content.$key"), 'price'))->each->toBeNull();
    }
})->note('Remove the price assertion once the owner adds real prices.');

test('every referenced photo exists', function () {
    $names = collect(['dayouts', 'weddings', 'offers', 'activities', 'gallery'])
        ->flatMap(fn ($key) => array_column(config("content.$key"), 'photo'));

    $names->each(fn ($name) => expect(public_path("images/photos/$name.webp"))->toBeFile());
});

test('call and WhatsApp clicks are recorded', function () {
    $this->postJson('/contact-click', ['kind' => 'call', 'page' => '/day-out', 'service' => 'day-out'])->assertNoContent();

    expect(ContactClick::sole()->only('kind', 'page', 'service'))->toBe(['kind' => 'call', 'page' => '/day-out', 'service' => 'day-out']);
});

test('invalid click data is rejected', function () {
    $this->postJson('/contact-click', ['kind' => 'email', 'page' => 'https://x.test', 'service' => 'x'])->assertUnprocessable();

    expect(ContactClick::count())->toBe(0);
});
