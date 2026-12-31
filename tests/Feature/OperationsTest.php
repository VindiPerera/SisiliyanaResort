<?php

use App\Models\Booking;
use App\Models\Customer;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->withoutVite();
    $this->seed();
    $this->travelTo('2027-01-10 10:00');
    $this->owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($this->owner);
    $this->room = RoomType::where('slug', 'king-suite')->first();
    $this->room->update(['price' => 10000, 'quantity' => 1]);
});

function stay(array $change = []): array
{
    return $change + [
        'type' => 'room', 'room_type_id' => test()->room->id, 'date' => '2027-01-10', 'end_date' => '2027-01-13',
        'rooms' => 1, 'guests' => 2, 'name' => 'Nimal Perera', 'phone' => '077 123 4567',
    ];
}

function make(array $change = []): Booking
{
    test()->post('/admin/bookings', stay($change))->assertSessionHasNoErrors();

    return Booking::latest('id')->first();
}

function move(Booking $b, string $status)
{
    return test()->post("/admin/bookings/{$b->id}/status", ['status' => $status]);
}

function nights(Booking $b): array
{
    return DB::table('room_nights')->where('booking_id', $b->id)->orderBy('date')->pluck('date')->all();
}

test('dates can be changed, keeping or recalculating the price', function () {
    $booking = make(['date' => '2027-02-01', 'end_date' => '2027-02-03']);

    // Overlapping its own nights is not a clash.
    $this->put("/admin/bookings/{$booking->id}/details", stay(['date' => '2027-02-02', 'end_date' => '2027-02-06', 'reprice' => 1]))->assertSessionHasNoErrors();
    expect($booking->refresh()->total)->toBe(40000)->and(nights($booking))->toHaveCount(4);

    $this->put("/admin/bookings/{$booking->id}/details", stay(['date' => '2027-03-01', 'end_date' => '2027-03-02', 'reprice' => 0]))->assertSessionHasNoErrors();
    expect($booking->refresh()->total)->toBe(40000)->and(nights($booking))->toBe(['2027-03-01']);
});

test('a change that does not fit leaves the booking as it was', function () {
    $first = make(['date' => '2027-02-01', 'end_date' => '2027-02-03']);
    $second = make(['date' => '2027-02-10', 'end_date' => '2027-02-12', 'phone' => '0712223333']);

    $this->put("/admin/bookings/{$second->id}/details", stay(['date' => '2027-02-02', 'end_date' => '2027-02-04']))->assertSessionHasErrors('rooms');
    expect($second->refresh()->date->toDateString())->toBe('2027-02-10')->and(nights($second))->toHaveCount(2)->and(nights($first))->toHaveCount(2);
});

test('a walk-in is checked in at once, can extend, and leaving early frees the room', function () {
    $booking = make(['walk_in' => 1]);
    expect($booking->status)->toBe('checked_in');

    $this->travelTo('2027-01-11 09:00');
    $this->put("/admin/bookings/{$booking->id}/details", stay(['end_date' => '2027-01-15', 'reprice' => 1]))->assertSessionHasNoErrors();
    expect($booking->refresh()->total)->toBe(50000)->and(nights($booking))->toHaveCount(5);
    $this->put("/admin/bookings/{$booking->id}/details", stay(['date' => '2027-01-11', 'end_date' => '2027-01-15']))->assertSessionHasErrors('date');

    move($booking, 'checked_out')->assertSessionHasNoErrors();
    expect(nights($booking))->toBe(['2027-01-10'])->and(DB::table('dirty_rooms')->count())->toBe(1);
    make(['date' => '2027-01-11', 'end_date' => '2027-01-12', 'phone' => '0712223333']);
});

test('arrivals cannot happen early, and mistakes can be undone if the room is still free', function () {
    $booking = make(['date' => '2027-02-01', 'end_date' => '2027-02-03']);
    move($booking, 'confirmed');
    move($booking, 'checked_in')->assertSessionHasErrors('status');
    move($booking, 'no_show')->assertSessionHasErrors('status');

    move($booking, 'cancelled')->assertSessionHasNoErrors();
    move($booking, 'pending')->assertSessionHasNoErrors();
    expect(nights($booking))->toHaveCount(2);

    move($booking, 'cancelled');
    make(['date' => '2027-02-02', 'end_date' => '2027-02-03', 'phone' => '0712223333']);
    move($booking, 'pending')->assertSessionHasErrors('rooms');
    expect($booking->refresh()->status)->toBe('cancelled')->and(nights($booking))->toBe([]);

    expect($booking->events()->count())->toBeGreaterThan(3);
});

test('nobody is checked into a room that is still occupied', function () {
    make(['end_date' => '2027-01-11', 'walk_in' => 1]);
    $this->travelTo('2027-01-11 15:00');
    $next = make(['date' => '2027-01-11', 'end_date' => '2027-01-12', 'phone' => '0712223333']);
    move($next, 'confirmed');
    move($next, 'checked_in')->assertSessionHasErrors('status');
    move(Booking::oldest('id')->first(), 'checked_out');
    move($next, 'checked_in')->assertSessionHasNoErrors();
});

test('a guest who stays past their date shows as late to leave', function () {
    make(['end_date' => '2027-01-11', 'walk_in' => 1]);
    $this->travelTo('2027-01-12 15:00');
    $this->get('/admin')->assertInertia(fn (Page $p) => $p->has('lists.Late to leave', 1));
});

test('weddings and tables can be marked completed on the day', function () {
    $this->post('/admin/bookings', ['type' => 'table', 'date' => '2027-01-10', 'time' => '7:00 pm', 'guests' => 4, 'name' => 'T', 'phone' => '0771234567']);
    $table = Booking::sole();
    move($table, 'confirmed');
    move($table, 'checked_out')->assertSessionHasNoErrors();
});

test('a blocked room cannot be booked until it is released', function () {
    $block = ['room_type_id' => $this->room->id, 'unit' => 1, 'from' => '2027-02-01', 'to' => '2027-02-05', 'reason' => 'Painting'];
    $this->post('/admin/room-blocks', $block)->assertSessionHasNoErrors();
    $this->post('/admin/bookings', stay(['date' => '2027-02-04', 'end_date' => '2027-02-06']))->assertSessionHasErrors('rooms');
    $this->post('/admin/room-blocks', $block)->assertSessionHasErrors('unit');
    $this->get('/admin/calendar?from=2027-02-01')->assertInertia(fn (Page $p) => $p->where("cells.{$this->room->id}-1-2027-02-01.label", 'Painting'));

    $this->delete('/admin/room-blocks/'.DB::table('room_blocks')->value('id'));
    make(['date' => '2027-02-04', 'end_date' => '2027-02-06']);
});

test('one customer is kept per mobile number, and staff see their history', function () {
    make(['date' => '2027-02-01', 'end_date' => '2027-02-02']);
    make(['date' => '2027-03-01', 'end_date' => '2027-03-02', 'phone' => '+94 77 123 4567', 'name' => 'N. Perera']);
    $customer = Customer::sole();

    $this->getJson('/admin/customers/lookup?phone=0771234567')->assertJsonPath('name', 'Nimal Perera')->assertJsonCount(2, 'upcoming');
    $this->get('/admin/customers?search=nimal')->assertInertia(fn (Page $p) => $p->where('customers.total', 1));

    $this->put("/admin/customers/{$customer->id}", ['name' => 'Nimal Perera', 'phone' => '0771234567', 'id_number' => '901234567V'])->assertSessionHasNoErrors();
    expect(DB::table('customers')->value('id_number'))->not->toContain('901234567V');
    $this->get("/admin/customers/{$customer->id}")->assertInertia(fn (Page $p) => $p->where('customer.id_number', '901234567V')->has('bookings', 2));

    $this->actingAs(User::factory()->create(['role' => 'events']));
    $this->get("/admin/customers/{$customer->id}")->assertInertia(fn (Page $p) => $p->where('customer.id_number', null)->has('bookings', 0));
});

test('the owner manages staff, and a switched-off account is shut out', function () {
    $data = ['name' => 'Kamala', 'email' => 'kamala@example.com', 'role' => 'front_office', 'password' => 'long-enough-pass', 'is_active' => 1];
    $this->post('/admin/users', $data)->assertSessionHasNoErrors();
    $user = User::where('email', 'kamala@example.com')->first();
    $this->put("/admin/users/{$this->owner->id}", ['role' => 'front_office', 'email' => $this->owner->email] + $data)->assertSessionHasErrors('role');

    $this->flushSession();
    $this->actingAs($user)->get('/admin/users')->assertForbidden();
    $this->flushSession();
    $this->actingAs($this->owner)->put("/admin/users/{$user->id}", ['is_active' => 0, 'password' => ''] + $data)->assertSessionHasNoErrors();
    $this->flushSession();
    $this->actingAs($user->fresh())->get('/admin')->assertRedirect('/admin/login');
    $this->post('/admin/login', ['email' => $data['email'], 'password' => $data['password']])->assertSessionHasErrors('email');
});

test('staff change their own password with the current one', function () {
    $this->put('/admin/password', ['current_password' => 'wrong', 'password' => 'a-new-long-pass', 'password_confirmation' => 'a-new-long-pass'])->assertSessionHasErrors('current_password');
    $this->put('/admin/password', ['current_password' => 'password', 'password' => 'a-new-long-pass', 'password_confirmation' => 'a-new-long-pass'])->assertSessionHasNoErrors();
});

test('the new screens open', function (string $url) {
    make();
    $this->get($url)->assertOk();
})->with(['/admin/calendar', '/admin/customers', '/admin/housekeeping', '/admin/users', '/admin/password', '/admin/bookings/new?type=room&date=2027-02-01', '/admin']);

test('a room with bookings ahead cannot be removed from the count', function () {
    make();
    $data = ['name' => 'King Suite', 'bed' => '1 king bed', 'sleeps' => 2, 'quantity' => 0, 'summary' => 'x', 'is_published' => 1];
    $this->put("/admin/rooms/{$this->room->id}", $data)->assertSessionHasErrors('quantity');
});

test('moving a guest mid-stay leaves the old room to be cleaned, and a blocked room type can be deleted', function () {
    $this->room->update(['quantity' => 2]);
    $booking = make(['walk_in' => 1]);
    $this->put("/admin/bookings/{$booking->id}/details", stay(['unit' => 2]))->assertSessionHasNoErrors();
    expect($booking->units())->toBe([2])->and(DB::table('dirty_rooms')->pluck('unit')->all())->toBe([1]);

    $other = RoomType::where('slug', 'double-room')->first();
    $this->post('/admin/room-blocks', ['room_type_id' => $other->id, 'unit' => 1, 'from' => '2027-02-01', 'to' => '2027-02-03', 'reason' => 'x']);
    $this->delete("/admin/rooms/{$other->id}")->assertSessionHasNoErrors();
    expect(RoomType::find($other->id))->toBeNull();
});
