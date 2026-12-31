<?php

use App\Actions\ChangeStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->withoutVite();
    $this->seed();
    $this->travelTo('2027-01-01 10:00');
});

function roomData(array $change = []): array
{
    return $change + [
        'room_type_id' => RoomType::where('slug', 'king-suite')->value('id'),
        'date' => '2027-02-10', 'end_date' => '2027-02-12', 'rooms' => 1, 'guests' => 2,
        'name' => 'Test Guest', 'phone' => '077 123 4567',
    ];
}

function dayoutData(array $change = []): array
{
    return $change + [
        'package_id' => Package::where('name', 'Family day-out')->value('id'),
        'date' => '2027-02-10', 'guests' => 30, 'name' => 'Test Guest', 'phone' => '077 123 4567',
    ];
}

function weddingData(): array
{
    return ['date' => '2027-03-14', 'guests' => 200, 'name' => 'Test Couple', 'phone' => '077 123 4567'];
}

function staff(string $role = 'owner'): User
{
    return User::factory()->create(['role' => $role]);
}

test('a room booking holds every night and shows a reference once', function () {
    $this->post('/book/room', roomData())->assertRedirect('/book/done');

    $booking = Booking::sole();
    expect($booking->status)->toBe('pending')->and($booking->total)->toBeNull();
    expect(DB::table('room_nights')->pluck('date')->all())->toBe(['2027-02-10', '2027-02-11']);
    $this->get('/book/done')->assertInertia(fn (Page $p) => $p->where('booking.reference', $booking->reference));
});

test('the last room cannot be booked twice, and checkout day is free', function () {
    $this->post('/book/room', roomData())->assertSessionHasNoErrors();
    $this->post('/book/room', roomData(['date' => '2027-02-11', 'end_date' => '2027-02-13']))->assertSessionHasErrors('rooms');
    $this->post('/book/room', roomData(['date' => '2027-02-12', 'end_date' => '2027-02-13']))->assertSessionHasNoErrors();

    expect(Booking::count())->toBe(2);
});

test('a set price gives a total for the nights and rooms', function () {
    RoomType::where('slug', 'king-suite')->update(['price' => 1000, 'quantity' => 2]);
    $this->post('/book/room', roomData(['rooms' => 2, 'guests' => 4]));

    expect(Booking::sole()->total)->toBe(4000);
});

test('too many guests, past dates and very long stays are refused', function (array $change, string $field) {
    $this->post('/book/room', roomData($change))->assertSessionHasErrors($field);
    expect(Booking::count())->toBe(0);
})->with([
    [['guests' => 3], 'guests'],
    [['date' => '2026-12-01', 'end_date' => '2026-12-02'], 'date'],
    [['end_date' => '2027-04-01'], 'end_date'],
]);

test('cancelling frees the room', function () {
    $this->post('/book/room', roomData());
    app(ChangeStatus::class)(Booking::sole(), 'cancelled');
    $this->post('/book/room', roomData())->assertSessionHasNoErrors();
});

test('day-out places stop at the daily limit', function () {
    $this->post('/book/day-out', dayoutData())->assertSessionHasNoErrors();
    $this->post('/book/day-out', dayoutData(['guests' => 11]))->assertSessionHasErrors('guests'); // family cap 40
    $group = Package::where('name', 'Group and office day-out')->value('id');
    $this->post('/book/day-out', dayoutData(['package_id' => $group, 'guests' => 31]))->assertSessionHasErrors('guests'); // day cap 60
    $this->post('/book/day-out', dayoutData(['package_id' => $group]))->assertSessionHasNoErrors();
});

test('only one wedding can be confirmed on a date', function () {
    $this->post('/book/wedding', weddingData());
    $this->post('/book/wedding', weddingData());
    [$first, $second] = Booking::orderBy('id')->get()->all();

    app(ChangeStatus::class)($first, 'confirmed');
    expect(fn () => app(ChangeStatus::class)($second, 'confirmed'))->toThrow(Illuminate\Validation\ValidationException::class);
    $this->post('/book/wedding', weddingData())->assertSessionHasErrors('date');

    app(ChangeStatus::class)($first, 'cancelled');
    app(ChangeStatus::class)($second, 'confirmed');
    expect($second->status)->toBe('confirmed');
});

test('a table request is saved', function () {
    $this->post('/book/table', ['date' => '2027-02-10', 'time' => '7:00 pm', 'guests' => 4, 'name' => 'T', 'phone' => '0771234567'])->assertSessionHasNoErrors();
    expect(Booking::sole()->type)->toBe('table');
});

test('booking pages render', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/book', '/book?check_in=2027-02-10&check_out=2027-02-12&guests=2&rooms=1', '/book/day-out', '/book/wedding', '/book/table']);

test('the portal needs a staff sign in', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/bookings')->assertRedirect('/admin/login');

    $user = User::factory()->create(['password' => 'correct-horse-battery']);
    $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->post('/admin/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertRedirect('/admin/bookings'); // back to the page first asked for
});

test('the owner sees every kind of booking and can work with one', function () {
    $this->post('/book/room', roomData());
    $this->post('/book/day-out', dayoutData());
    $this->post('/book/wedding', weddingData());
    $booking = Booking::where('type', 'room')->sole();
    $this->actingAs(staff());

    $this->get('/admin')->assertOk();
    $this->get('/admin/bookings')->assertInertia(fn (Page $p) => $p->where('bookings.total', 3));
    $this->get('/admin/bookings?type=wedding')->assertInertia(fn (Page $p) => $p->where('bookings.total', 1));
    $this->get("/admin/bookings/{$booking->id}")->assertOk();
    $this->post("/admin/bookings/{$booking->id}/status", ['status' => 'confirmed'])->assertSessionHasNoErrors();
    $this->post("/admin/bookings/{$booking->id}/status", ['status' => 'checked_out'])->assertSessionHasErrors('status');
    $this->put("/admin/bookings/{$booking->id}", ['total' => 25000, 'staff_notes' => 'Deposit agreed']);
    expect($booking->refresh()->only('status', 'total'))->toBe(['status' => 'confirmed', 'total' => 25000]);
});

test('staff enter phone bookings and set prices', function () {
    $this->actingAs(staff());
    $this->post('/admin/bookings', ['type' => 'room'] + roomData())->assertSessionHasNoErrors();
    expect(Booking::sole()->source)->toBe('staff');

    $room = RoomType::first();
    $this->put("/admin/catalog/rooms/{$room->id}", ['price' => 9000, 'quantity' => 3])->assertSessionHasNoErrors();
    expect($room->refresh()->only('price', 'quantity'))->toBe(['price' => 9000, 'quantity' => 3]);
    $this->get('/admin/catalog')->assertOk();
});

test('roles limit what staff can see and change', function () {
    $this->post('/book/wedding', weddingData());
    $wedding = Booking::sole();

    $this->actingAs(staff('front_office'));
    $this->get('/admin/bookings')->assertInertia(fn (Page $p) => $p->where('bookings.total', 0));
    $this->get("/admin/bookings/{$wedding->id}")->assertForbidden();
    $this->get('/admin/catalog')->assertForbidden();

    $this->actingAs(staff('accounts'));
    $this->get("/admin/bookings/{$wedding->id}")->assertOk();
    $this->post("/admin/bookings/{$wedding->id}/status", ['status' => 'confirmed'])->assertForbidden();
});
