<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Everyone who has booked, one record for each mobile number. */
class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->allow($request);
        $search = is_string($request->query('search')) ? $request->query('search') : '';
        $term = '%'.addcslashes($search, '%_\\').'%';
        $bill = Booking::BILL_SQL;
        $paid = Booking::PAID_SQL;

        $customers = Customer::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term)))
            ->select('customers.*')
            ->selectRaw("(select count(*) from bookings where bookings.customer_id = customers.id and bookings.status in ('checked_in','checked_out')) as visits")
            ->selectRaw("(select coalesce(sum($paid), 0) from bookings where bookings.customer_id = customers.id) as paid")
            // Matches the billing page: unpriced and untouched requests owe nothing.
            ->selectRaw("(select coalesce(sum(greatest($bill - $paid, 0)), 0) from bookings where bookings.customer_id = customers.id
                and (bookings.total is not null or bookings.status in ('cancelled','no_show')) and (bookings.status != 'pending' or $paid > 0)) as owing")
            ->latest('id')->paginate(25)->withQueryString()
            ->through(fn (Customer $c) => [...$c->only('id', 'name', 'phone', 'email'), 'visits' => (int) $c->visits, 'paid' => (int) $c->paid, 'owing' => (int) $c->owing]);

        return Inertia::render('Admin/Customers', ['customers' => $customers, 'search' => $search]);
    }

    public function show(Request $request, Customer $customer): Response
    {
        $role = $this->allow($request);

        return Inertia::render('Admin/Customer', [
            'customer' => [
                ...$customer->only('id', 'name', 'phone', 'email', 'address', 'notes'),
                'id_number' => $role->handlesRooms() ? $customer->id_number : null,
            ],
            'bookings' => $customer->bookings()->whereIn('type', $role->bookingTypes())->with('roomType:id,name', 'package:id,name')->latest('date')->get()->map(BookingController::row(...)),
            'canEdit' => $role !== Role::Accounts,
            'seesId' => $role->handlesRooms(),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $role = $this->allow($request);
        abort_if($role === Role::Accounts, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{9,}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'id_number' => ['nullable', 'string', 'max:30'],
        ]);

        if (! $role->handlesRooms()) {
            unset($data['id_number']);
        }

        $data['phone_key'] = Customer::key($data['phone']);

        if (Customer::where('phone_key', $data['phone_key'])->whereKeyNot($customer->id)->exists()) {
            throw ValidationException::withMessages(['phone' => 'Another customer already has this number.']);
        }

        $customer->update($data);

        return back()->with('success', 'Customer saved.');
    }

    /** For the booking form: who has this number, and what they already have coming. */
    public function lookup(Request $request): JsonResponse
    {
        $role = $this->allow($request);
        $phone = $request->validate(['phone' => ['required', 'string', 'max:20']])['phone'];
        $customer = Customer::where('phone_key', Customer::key($phone))->first();

        return response()->json($customer ? [
            ...$customer->only('name', 'email', 'notes'),
            'upcoming' => $customer->bookings()->whereIn('type', $role->bookingTypes())->whereIn('status', Booking::EDITABLE)->orderBy('date')->limit(5)->get()
                ->map(fn (Booking $b) => "{$b->reference} on {$b->date->toDateString()}"),
        ] : null);
    }

    private function allow(Request $request)
    {
        $role = $request->user()->role;
        abort_if($role->bookingTypes() === [], 403);

        return $role;
    }
}
