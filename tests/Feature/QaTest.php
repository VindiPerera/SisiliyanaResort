<?php

use App\Models\Booking;
use App\Models\Package;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutVite();
    $this->seed();
    $this->travelTo('2027-01-10 10:00');
    $this->owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($this->owner);
    $this->room = RoomType::where('slug', 'king-suite')->first();
    $this->room->update(['price' => 10000, 'quantity' => 2]);
});

function qaStay(array $change = []): array
{
    return $change + [
        'type' => 'room', 'room_type_id' => test()->room->id, 'date' => '2027-01-10', 'end_date' => '2027-01-12',
        'rooms' => 1, 'guests' => 2, 'name' => 'Nimal Perera', 'phone' => '077 123 4567',
    ];
}

function qaMake(array $change = []): Booking
{
    test()->post('/admin/bookings', qaStay($change))->assertSessionHasNoErrors();

    return Booking::latest('id')->first();
}

function qaMove(Booking $b, string ...$statuses): void
{
    foreach ($statuses as $status) {
        test()->post("/admin/bookings/{$b->id}/status", ['status' => $status])->assertSessionHasNoErrors();
    }
}

test('correcting a guest detail does not overwrite an agreed price', function () {
    $b = qaMake();
    $this->put("/admin/bookings/{$b->id}", ['total' => 15000]);
    $this->put("/admin/bookings/{$b->id}/details", qaStay(['phone' => '071 999 8888', 'reprice' => 1]))->assertSessionHasNoErrors();
    expect($b->refresh()->total)->toBe(15000);
});

test('undoing a check-out takes the room off the cleaning list', function () {
    $b = qaMake(['walk_in' => 1]);
    qaMove($b, 'checked_out');
    qaMove($b, 'checked_in');
    expect(DB::table('dirty_rooms')->count())->toBe(0)->and($b->units())->toBe([1]);
});

test('a stay that is already over cannot be checked in', function () {
    $b = qaMake();
    qaMove($b, 'confirmed');
    $this->travelTo('2027-01-20 10:00');
    $this->post("/admin/bookings/{$b->id}/status", ['status' => 'checked_in'])->assertSessionHasErrors('status');
});

test('a special date does not follow a package that becomes another kind', function () {
    $data = ['kind' => 'special', 'name' => 'New Year', 'text' => 'x', 'unit' => 'per person', 'event_date' => '2027-01-11', 'is_published' => 1];
    $this->post('/admin/packages', $data);
    $p = Package::where('name', 'New Year')->first();
    $this->put("/admin/packages/{$p->id}", ['kind' => 'dayout'] + $data)->assertSessionHasNoErrors();
    expect($p->refresh()->event_date)->toBeNull();
});

test('a new password signs the account out elsewhere', function () {
    $user = User::factory()->create(['role' => 'owner']);
    auth()->logout();
    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/admin')->assertOk();

    // Someone else, or the owner, sets a new password.
    $user->fresh()->update(['password' => 'a-different-long-one']);
    auth()->forgetGuards();
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('changing your own password keeps you signed in', function () {
    auth()->logout();
    $this->post('/admin/login', ['email' => $this->owner->email, 'password' => 'password']);
    $this->get('/admin')->assertOk();
    $this->put('/admin/password', ['current_password' => 'password', 'password' => 'a-new-long-pass', 'password_confirmation' => 'a-new-long-pass'])->assertSessionHasNoErrors();
    auth()->forgetGuards();
    $this->get('/admin')->assertOk();
});

test('a nonsense package address is a 404, not a crash', function () {
    $this->get('/packages/99999999999999999999')->assertNotFound();
});

test('no page crashes for any role', function (string $role) {
    $b = qaMake(['walk_in' => 1]);
    $this->post("/admin/bookings/{$b->id}/payments", ['kind' => 'payment', 'method' => 'cash', 'amount' => 100, 'paid_on' => '2027-01-10']);
    $this->actingAs(User::factory()->create(['role' => $role]));

    $urls = ['/admin', '/admin/bookings', '/admin/bookings?type=room&status=checked_in&from=2027-01-01&search=Nim', '/admin/bookings/new', "/admin/bookings/{$b->id}", "/admin/bookings/{$b->id}/edit",
        "/admin/bookings/{$b->id}/invoice", "/admin/bookings/{$b->id}/invoice.pdf", '/admin/payments/1/receipt', '/admin/calendar', '/admin/customers', "/admin/customers/{$b->customer_id}",
        '/admin/customers/lookup?phone=0771234567', '/admin/housekeeping', '/admin/billing', '/admin/expenses', '/admin/reports', '/admin/reports/payments.csv',
        '/admin/rooms', '/admin/packages', '/admin/gallery', '/admin/users', '/admin/password'];

    foreach ($urls as $url) {
        $url = str_replace('/payments/1/', '/payments/'.DB::table('payments')->value('id').'/', $url);
        expect($this->get($url)->baseResponse->getStatusCode())->toBeIn([200, 403], "$role $url");
    }
})->with(['owner', 'front_office', 'restaurant', 'events', 'accounts', 'housekeeping']);

test('bad input is refused without crashing', function () {
    $b = qaMake(['walk_in' => 1]);
    $pay = fn (array $change) => $this->post("/admin/bookings/{$b->id}/payments", $change + ['kind' => 'payment', 'method' => 'cash', 'amount' => 100, 'paid_on' => '2027-01-10']);
    $pay(['amount' => -5])->assertSessionHasErrors('amount');
    $pay(['amount' => '10.50'])->assertSessionHasErrors('amount');
    $pay(['amount' => 0])->assertSessionHasErrors('amount');
    $pay(['paid_on' => '2027-02-01'])->assertSessionHasErrors('paid_on');
    $pay(['method' => 'bitcoin'])->assertSessionHasErrors('method');
    $this->put("/admin/bookings/{$b->id}", ['total' => -1])->assertSessionHasErrors('total');
    $this->post("/admin/bookings/{$b->id}/charges", ['category' => 'food', 'description' => 'x', 'qty' => 0, 'unit_price' => 5])->assertSessionHasErrors('qty');
    $this->post('/admin/bookings', qaStay(['unit' => 99]))->assertSessionHasErrors('unit');
    $this->post('/admin/bookings', qaStay(['unit' => 'abc']))->assertSessionHasErrors('unit');
    $this->post('/admin/bookings', qaStay(['name' => ['a'], 'phone' => 'call me']))->assertSessionHasErrors(['name', 'phone']);
    $this->post('/admin/bookings', qaStay(['guests' => 9]))->assertSessionHasErrors('guests');
    $this->post('/admin/housekeeping', ['room_type_id' => 999, 'unit' => 1, 'dirty' => 1])->assertSessionHasErrors('room_type_id');
    $this->get('/admin/calendar?from=banana')->assertSessionHasErrors('from');
    $this->get('/admin/reports?from=banana')->assertSessionHasErrors('from');
});

test('day-out, wedding and table bookings can each be changed and reinstated', function () {
    $who = ['name' => 'T', 'phone' => '0771234567'];
    $family = Package::where('name', 'Family day-out')->value('id');
    $cases = [
        ['type' => 'dayout', 'package_id' => $family, 'date' => '2027-02-10', 'guests' => 40],
        ['type' => 'wedding', 'date' => '2027-03-14', 'guests' => 200],
        ['type' => 'table', 'date' => '2027-02-10', 'time' => '7:00 pm', 'guests' => 4],
    ];

    foreach ($cases as $case) {
        $this->post('/admin/bookings', $case + $who)->assertSessionHasNoErrors();
        $b = Booking::latest('id')->first();
        $this->get("/admin/bookings/{$b->id}/edit")->assertOk();
        qaMove($b, 'confirmed');
        // Saving unchanged must not collide with its own places or hall date.
        $this->put("/admin/bookings/{$b->id}/details", $case + $who)->assertSessionHasNoErrors();
        $this->put("/admin/bookings/{$b->id}/details", ['date' => '2027-04-01'] + $case + $who)->assertSessionHasNoErrors();
        expect($b->refresh()->date->toDateString())->toBe('2027-04-01');
        qaMove($b, 'cancelled', 'pending');
    }

    expect(Booking::whereNotNull('hall_date')->count())->toBe(0);
});

test('a confirmed wedding that moves takes its hall date with it', function () {
    $this->post('/admin/bookings', ['type' => 'wedding', 'date' => '2027-03-14', 'guests' => 200, 'name' => 'T', 'phone' => '0771234567']);
    $b = Booking::sole();
    qaMove($b, 'confirmed');
    $this->put("/admin/bookings/{$b->id}/details", ['date' => '2027-03-21', 'guests' => 200, 'name' => 'T', 'phone' => '0771234567']);
    expect($b->refresh()->hall_date->toDateString())->toBe('2027-03-21');
});

test('a same-day check-out remembers the room, and undoing it returns the guest there', function () {
    $b = qaMake(['walk_in' => 1, 'unit' => 2]);
    qaMove($b, 'checked_out');
    expect($b->refresh()->units())->toBe([2]);
    qaMove($b, 'checked_in');
    expect($b->refresh()->units())->toBe([2]);
});

test('the price follows the number of nights, not a simple move of dates', function () {
    $b = qaMake(['date' => '2027-02-01', 'end_date' => '2027-02-03']);
    $this->put("/admin/bookings/{$b->id}", ['total' => 15000]);
    $this->put("/admin/bookings/{$b->id}/details", qaStay(['date' => '2027-03-01', 'end_date' => '2027-03-03', 'reprice' => 1]));
    expect($b->refresh()->total)->toBe(15000);
    $this->put("/admin/bookings/{$b->id}/details", qaStay(['date' => '2027-03-01', 'end_date' => '2027-03-04', 'reprice' => 1]));
    expect($b->refresh()->total)->toBe(30000);
});

test('an owner changing their own password on the staff page stays signed in', function () {
    auth()->logout();
    $this->post('/admin/login', ['email' => $this->owner->email, 'password' => 'password']);
    $this->put("/admin/users/{$this->owner->id}", ['name' => 'O', 'email' => $this->owner->email, 'role' => 'owner', 'is_active' => 1, 'password' => 'another-long-pass'])->assertSessionHasNoErrors();
    auth()->forgetGuards();
    $this->get('/admin')->assertOk();
});
