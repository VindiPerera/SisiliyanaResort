<?php

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->withoutVite();
    $this->seed();
    $this->travelTo('2027-01-10 10:00');
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $rate = fn (string $name, string $unit, int $price) => Package::create(['kind' => 'pool', 'name' => $name, 'text' => 'x', 'unit' => $unit, 'price' => $price]);
    $this->whole = $rate('Private pool', 'per hour', 5000);
    $this->shared = $rate('Swim', 'per person per hour', 500);
});

function swim(Package $rate, int $start, int $hours, int $guests = 2, array $change = []): array
{
    return $change + [
        'type' => 'pool', 'package_id' => $rate->id, 'date' => '2027-02-01', 'start_hour' => $start, 'hours' => $hours,
        'guests' => $guests, 'name' => 'T', 'phone' => '0771234567',
    ];
}

test('the price follows the hours, and the people when shared', function () {
    $this->post('/admin/bookings', swim($this->whole, 9, 3, 8))->assertSessionHasNoErrors();
    $this->post('/admin/bookings', swim($this->shared, 13, 2, 3, ['children' => 1]))->assertSessionHasNoErrors();
    expect(Booking::pluck('total')->all())->toBe([15000, 4000])->and(Booking::first()->timeLabel())->toBe('9:00 am to 12:00 pm');
});

test('a private hire shuts others out for its hours only', function () {
    $this->post('/admin/bookings', swim($this->whole, 10, 2));
    $this->post('/admin/bookings', swim($this->shared, 11, 1))->assertSessionHasErrors('start_hour');
    $this->post('/admin/bookings', swim($this->whole, 9, 2))->assertSessionHasErrors('start_hour');
    $this->post('/admin/bookings', swim($this->shared, 12, 1))->assertSessionHasNoErrors();
    $this->post('/admin/bookings', swim($this->whole, 9, 1))->assertSessionHasNoErrors();
});

test('shared swimmers are counted hour by hour', function () {
    $this->post('/admin/bookings', swim($this->shared, 9, 1, 20))->assertSessionHasNoErrors();
    $this->post('/admin/bookings', swim($this->shared, 10, 1, 20))->assertSessionHasNoErrors();
    $this->post('/admin/bookings', swim($this->shared, 9, 2, 10))->assertSessionHasNoErrors();
    $this->post('/admin/bookings', swim($this->shared, 9, 1, 1))->assertSessionHasErrors('guests');
});

test('hours outside opening time are refused', function (int $start, int $hours) {
    $this->post('/admin/bookings', swim($this->whole, $start, $hours))->assertSessionHasErrors('hours');
})->with([[8, 1], [17, 2]]);

test('a pool booking can be extended, cancelled, reinstated and billed', function () {
    $this->post('/admin/bookings', swim($this->whole, 10, 1, 2, ['date' => '2027-01-10', 'walk_in' => 1]))->assertSessionHasNoErrors();
    $b = Booking::sole();
    expect($b->status)->toBe('checked_in');

    $this->put("/admin/bookings/{$b->id}/details", swim($this->whole, 10, 3, 2, ['date' => '2027-01-10', 'reprice' => 1]))->assertSessionHasNoErrors();
    expect($b->refresh()->total)->toBe(15000);
    $this->get("/admin/bookings/{$b->id}/edit")->assertOk();
    $this->get("/admin/bookings/{$b->id}/invoice")->assertOk();
    $this->get("/admin/bookings/{$b->id}/invoice.pdf")->assertOk();
    $this->post("/admin/bookings/{$b->id}/status", ['status' => 'checked_out'])->assertSessionHasNoErrors();

    $this->post('/admin/bookings', swim($this->whole, 14, 1));
    $next = Booking::latest('id')->first();
    $this->post("/admin/bookings/{$next->id}/status", ['status' => 'cancelled']);
    $this->post('/admin/bookings', swim($this->whole, 14, 1));
    $this->post("/admin/bookings/{$next->id}/status", ['status' => 'pending'])->assertSessionHasErrors('start_hour');
});

test('the owner adds a pool rate and visitors see it', function () {
    $data = ['kind' => 'pool', 'name' => 'Evening swim', 'text' => 'x', 'price' => 400, 'unit' => 'per person per hour', 'capacity' => 15, 'is_published' => 1];
    $this->post('/admin/packages', $data)->assertSessionHasNoErrors();
    $this->post('/admin/packages', ['unit' => 'per plate'] + $data)->assertSessionHasErrors('unit');
    $this->get('/day-out')->assertInertia(fn (Page $p) => $p->has('poolPackages', 3));
});
