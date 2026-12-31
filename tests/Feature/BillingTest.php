<?php

use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\Expense;
use App\Models\Package;
use App\Models\Payment;
use App\Models\RoomType;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->withoutVite();
    $this->seed();
    $this->travelTo('2027-01-01 10:00');
    $this->owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($this->owner);
    RoomType::where('slug', 'king-suite')->update(['price' => 10000]);
});

/** A two-night room booking worth LKR 20,000. */
function booked(array $change = []): Booking
{
    test()->post('/admin/bookings', $change + [
        'type' => 'room', 'room_type_id' => RoomType::where('slug', 'king-suite')->value('id'),
        'date' => '2027-02-10', 'end_date' => '2027-02-12', 'rooms' => 1, 'guests' => 2, 'name' => 'Nimal Perera', 'phone' => '077 123 4567',
    ])->assertSessionHasNoErrors();

    return Booking::latest('id')->first();
}

function payment(Booking $b, int $amount, array $change = [])
{
    return test()->post("/admin/bookings/{$b->id}/payments", $change + ['kind' => 'payment', 'method' => 'cash', 'amount' => $amount, 'paid_on' => '2027-01-01']);
}

test('a bill can be paid in parts, including after check-out', function () {
    $booking = booked();
    payment($booking, 5000)->assertSessionHasNoErrors();
    expect([$booking->bill(), $booking->paid()])->toBe([20000, 5000]);

    $this->travelTo('2027-02-10 14:00');

    foreach (['confirmed', 'checked_in', 'checked_out'] as $status) {
        $this->post("/admin/bookings/{$booking->id}/status", ['status' => $status])->assertSessionHasNoErrors();
    }

    payment($booking, 15001)->assertSessionHasErrors('amount');
    payment($booking, 15000, ['method' => 'card', 'paid_on' => '2027-02-10'])->assertSessionHasNoErrors();
    expect($booking->paid())->toBe(20000)
        ->and(Payment::latest('id')->first()->only('bill_total', 'paid_to_date'))->toBe(['bill_total' => 20000, 'paid_to_date' => 20000]);
});

test('extras and discounts change the bill, and a discount cannot exceed it', function () {
    $booking = booked();
    $add = fn (string $category, int $price, int $qty = 1) => $this->post("/admin/bookings/{$booking->id}/charges", ['category' => $category, 'description' => 'x', 'qty' => $qty, 'unit_price' => $price]);

    $add('food', 1500, 2)->assertSessionHasNoErrors();
    $add('discount', 1000)->assertSessionHasNoErrors();
    $add('discount', 99999)->assertSessionHasErrors('unit_price');
    expect($booking->bill())->toBe(22000);

    $this->post('/admin/charges/'.BookingCharge::first()->id.'/void', ['reason' => 'Typed twice'])->assertSessionHasNoErrors();
    expect($booking->bill())->toBe(19000)->and(BookingCharge::count())->toBe(2);
});

test('a cancelled booking owes only its fees and the rest can be refunded', function () {
    $booking = booked();
    payment($booking, 8000);
    $this->post("/admin/bookings/{$booking->id}/status", ['status' => 'cancelled']);
    $this->post("/admin/bookings/{$booking->id}/charges", ['category' => 'fee', 'description' => 'Cancellation', 'qty' => 1, 'unit_price' => 2000]);

    expect([$booking->refresh()->bill(), $booking->paid()])->toBe([2000, 8000]);
    $this->get('/admin/billing')->assertInertia(fn (Page $p) => $p->where('stats.Refunds due', 6000)->has('refunds', 1));

    payment($booking, 9000, ['kind' => 'refund'])->assertSessionHasErrors('amount');
    payment($booking, 6000, ['kind' => 'refund'])->assertSessionHasNoErrors();
    expect($booking->paid())->toBe(2000);
});

test('a voided receipt stays on file but no longer counts', function () {
    $booking = booked();
    payment($booking, 5000);
    $first = Payment::sole();

    $this->post("/admin/payments/{$first->id}/void", [])->assertSessionHasErrors('reason');
    $this->post("/admin/payments/{$first->id}/void", ['reason' => 'Wrong booking'])->assertSessionHasNoErrors();
    $this->post("/admin/payments/{$first->id}/void", ['reason' => 'Again'])->assertSessionHasErrors('void');
    expect($booking->paid())->toBe(0)->and(Payment::count())->toBe(1);
});

test('receipts and invoices come as PDF and as a printer page', function () {
    $booking = booked();
    payment($booking, 5000);
    $id = Payment::sole()->id;

    foreach (["/admin/payments/$id/receipt.pdf", "/admin/bookings/{$booking->id}/invoice.pdf"] as $url) {
        $response = $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        expect($response->getContent())->toStartWith('%PDF');
    }

    $this->get("/admin/payments/$id/receipt")->assertOk()->assertSee(Payment::sole()->number())->assertSee('15,000')->assertSee('80mm', false);

    // Lines fit the paper, and the page prints through the browser.
    $page = $this->get("/admin/bookings/{$booking->id}/invoice")->assertSee('window.print()', false)->assertDontSee('navigator.usb', false);
    foreach ([80 => 48, 58 => 32] as $width => $cols) {
        expect(max(array_map('strlen', explode("\n", $page->viewData('receipts')[$width]))))->toBe($cols);
    }
    $this->get("/admin/bookings/{$booking->id}/invoice")->assertOk()->assertSee('Nimal Perera')->assertSee('20,000');
});

test('money is limited by role', function () {
    $booking = booked();
    payment($booking, 5000);
    $receipt = Payment::sole()->id;

    $this->actingAs(User::factory()->create(['role' => 'front_office']));
    payment($booking, 1000)->assertSessionHasNoErrors();
    $this->post("/admin/payments/$receipt/void", ['reason' => 'x'])->assertForbidden();
    $this->post("/admin/bookings/{$booking->id}/charges", ['category' => 'discount', 'description' => 'x', 'qty' => 1, 'unit_price' => 5])->assertForbidden();
    $this->put("/admin/bookings/{$booking->id}", ['total' => 1])->assertSessionHasErrors('total');
    $this->get('/admin/reports')->assertForbidden();
    $this->get('/admin/billing')->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'restaurant']));
    payment($booking, 1000)->assertForbidden();
    $this->get("/admin/payments/$receipt/receipt.pdf")->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'accounts']));
    payment($booking, 1000)->assertSessionHasNoErrors();
});

test('reports add up payments, expenses and outstanding money', function () {
    $booking = booked();
    booked(['date' => '2027-03-10', 'end_date' => '2027-03-11']); // an unpaid request, not yet owed
    payment($booking, 5000);
    $this->post('/admin/expenses', ['spent_on' => '2027-01-01', 'category' => 'Salaries', 'description' => '=HYPERLINK("x")', 'method' => 'cash', 'amount' => 1200])->assertSessionHasNoErrors();

    $this->get('/admin/billing')->assertInertia(fn (Page $p) => $p->where('stats.Outstanding', 15000)->where('stats.Collected today', 5000)->where('stats.Deposits for coming bookings', 5000));
    $this->get('/admin/reports')->assertInertia(fn (Page $p) => $p->where('received', 5000)->where('spent', 1200)->where('byType.room', 5000)->where('byDay.0', ['2027-01-01', 5000]));
    $this->get('/admin')->assertOk();
    $this->get('/admin/expenses')->assertOk();
    expect($this->get('/admin/reports/expenses.csv')->assertOk()->streamedContent())->toContain("'=HYPERLINK");
    expect($this->get('/admin/reports/payments.csv')->streamedContent())->toContain(Payment::sole()->number());

    $this->post('/admin/expenses/'.Expense::sole()->id.'/void', ['reason' => 'Mistake']);
    $this->get('/admin/reports')->assertInertia(fn (Page $p) => $p->where('spent', 0));
});

test('a room package is shown on the website and priced into a booking', function () {
    $room = RoomType::where('slug', 'king-suite')->first();
    $this->post('/admin/packages', [
        'kind' => 'room', 'room_type_id' => $room->id, 'name' => 'Honeymoon', 'text' => 'Two nights together.', 'description' => 'Long text',
        'price' => 15000, 'unit' => 'per night', 'includes' => "Dinner: Candlelit\nBreakfast", 'min_nights' => 2, 'valid_to' => '2027-03-01', 'is_published' => 1,
    ])->assertSessionHasNoErrors();
    $package = Package::where('kind', 'room')->sole();

    expect(array_keys($package->includes))->toBe(['Dinner', 'Breakfast']);
    $this->get('/rooms')->assertInertia(fn (Page $p) => $p->where('roomPackages.0.name', 'Honeymoon'));
    $this->get('/rooms/king-suite')->assertInertia(fn (Page $p) => $p->has('roomPackages', 1));
    $this->get("/packages/{$package->id}")->assertInertia(fn (Page $p) => $p->where('item.description', 'Long text'));

    expect(booked(['package_id' => $package->id])->total)->toBe(30000);
    $base = ['type' => 'room', 'room_type_id' => $room->id, 'package_id' => $package->id, 'rooms' => 1, 'guests' => 2, 'name' => 'T', 'phone' => '0771234567'];
    $this->post('/admin/bookings', $base + ['date' => '2027-02-20', 'end_date' => '2027-02-21'])->assertSessionHasErrors('end_date');
    $this->post('/admin/bookings', $base + ['date' => '2027-04-01', 'end_date' => '2027-04-03'])->assertSessionHasErrors('package_id');
    $this->delete("/admin/rooms/{$room->id}")->assertSessionHasErrors('delete');

    $this->travelTo('2027-03-02');
    $this->get('/rooms')->assertInertia(fn (Page $p) => $p->has('roomPackages', 0));
    $this->get("/packages/{$package->id}")->assertNotFound();
});

test('a payment receipt lists the items added to the bill at that time', function () {
    $booking = booked();
    $add = fn (string $name) => $this->post("/admin/bookings/{$booking->id}/charges", ['category' => 'food', 'description' => $name, 'qty' => 2, 'unit_price' => 1500]);

    $add('Lunch buffet');
    payment($booking, 5000);
    $this->travel(1)->minutes();
    $add('Late dinner');

    $receipt = $this->get('/admin/payments/'.Payment::sole()->id.'/receipt')->assertOk()->viewData('receipts')[80];
    expect($receipt)->toContain('Lunch buffet', '3,000', '20,000', 'LKR 23,000')->not->toContain('Late dinner');
});
