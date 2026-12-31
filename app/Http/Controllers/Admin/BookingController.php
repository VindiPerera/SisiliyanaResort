<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeStatus;
use App\Actions\CreateBooking;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $types = $request->user()->role->bookingTypes();
        $query = fn () => Booking::whereIn('type', $types);
        $today = today()->toDateString();

        $money = $request->user()->role->seesAccounts() ? [
            'Collected today (LKR)' => number_format((int) Payment::whereNull('voided_at')->whereDate('paid_on', $today)->sum(DB::raw("case when kind = 'refund' then -amount else amount end"))),
        ] : [];

        return Inertia::render('Admin/Dashboard', [
            'stats' => $money + [
                'New requests' => $query()->where('status', 'pending')->count(),
                'Room arrivals today' => $query()->where('type', 'room')->whereDate('date', $today)->whereIn('status', ['pending', 'confirmed'])->count(),
                'Departures today' => $query()->where('type', 'room')->whereDate('end_date', $today)->where('status', 'checked_in')->count(),
                'Day-out guests today' => (int) $query()->where('type', 'dayout')->whereDate('date', $today)->whereIn('status', Booking::ACTIVE)->sum('guests'),
                'Upcoming weddings' => $query()->where('type', 'wedding')->whereDate('date', '>=', $today)->where('status', 'confirmed')->count(),
            ],
            'pending' => $query()->where('status', 'pending')->with('roomType:id,name', 'package:id,name')->latest('id')->limit(20)->get()->map(self::row(...)),
        ]);
    }

    public function index(Request $request): Response
    {
        $types = $request->user()->role->bookingTypes();
        $filters = $request->only('type', 'status', 'from', 'search');
        $bookings = Booking::with('roomType:id,name', 'package:id,name')
            ->whereIn('type', $types)
            ->when(is_string($request->query('type')), fn ($q) => $q->where('type', $request->query('type')))
            ->when(is_string($request->query('status')), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->date('from'), fn ($q, $from) => $q->whereDate('date', '>=', $from))
            ->when(is_string($request->query('search')), function ($q) use ($request) {
                $term = '%'.addcslashes($request->query('search'), '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('reference', 'like', $term));
            })
            ->latest('id')->paginate(25)->withQueryString()->through(self::row(...));

        return Inertia::render('Admin/Bookings', ['bookings' => $bookings, 'filters' => (object) $filters, 'types' => $types]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/NewBooking', [
            'types' => array_values(array_filter($request->user()->role->bookingTypes(), $request->user()->role->canChange(...))),
            'roomTypes' => RoomType::orderBy('id')->get(['id', 'name']),
            'packages' => Package::orderBy('id')->get(['id', 'name', 'kind', 'room_type_id', 'price', 'unit']),
            'times' => config('booking.table_times'),
        ]);
    }

    /** Phone and walk-in bookings, so online availability stays true. */
    public function store(Request $request, CreateBooking $create, ChangeStatus $change): RedirectResponse
    {
        $type = $request->validate(['type' => ['required', 'in:room,dayout,wedding,table']])['type'];
        abort_unless($request->user()->role->canChange($type), 403);

        $booking = $create->{$type}($request->validate(self::rules($type)) + ['source' => 'staff']);

        return redirect("/admin/bookings/{$booking->id}")->with('success', 'Booking saved as pending.');
    }

    public function show(Request $request, Booking $booking): Response
    {
        $role = $request->user()->role;
        abort_unless(in_array($booking->type, $role->bookingTypes(), true), 403);

        return Inertia::render('Admin/Booking', [
            'booking' => [...self::row($booking), ...$booking->only('email', 'notes', 'staff_notes', 'children', 'rooms', 'source'), 'created' => $booking->created_at->format('j M Y, g:i a')],
            'next' => $role->canChange($booking->type) ? array_values(array_filter(
                Booking::NEXT[$booking->status],
                // Arrival states apply to rooms and day-outs.
                fn ($s) => $s !== 'checked_in' || in_array($booking->type, ['room', 'dayout'], true),
            )) : [],
            'canEdit' => $role->canChange($booking->type),
            'billing' => self::billing($booking, $role),
        ]);
    }

    public function status(Request $request, Booking $booking, ChangeStatus $change): RedirectResponse
    {
        abort_unless($request->user()->role->canChange($booking->type), 403);
        $change($booking, $request->validate(['status' => ['required', 'string']])['status']);

        return back()->with('success', 'Status updated.');
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($request->user()->role->canChange($booking->type), 403);
        $data = $request->validate([
            'total' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'staff_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $booking, $data) {
            $current = Booking::lockForUpdate()->findOrFail($booking->id);
            $total = array_key_exists('total', $data) ? $data['total'] : $current->total;

            // Once money has been taken, lowering what is owed is the owner's decision.
            if ((string) $total !== (string) $current->total && $current->payments()->exists() && ! $request->user()->role->managesPrices()) {
                throw ValidationException::withMessages(['total' => 'Money has been taken for this booking. Only the owner can change the price now.']);
            }

            $current->update($data);
        });

        return back()->with('success', 'Saved.');
    }

    private static function billing(Booking $booking, Role $role): array
    {
        $bill = $booking->bill();
        $paid = $booking->paid();
        $voided = fn ($row) => $row->voided_at ? $row->void_reason : null;

        return [
            'price' => in_array($booking->status, Booking::CALLED_OFF, true) ? 0 : $booking->total,
            'bill' => $bill,
            'paid' => $paid,
            'balance' => $bill === null ? null : $bill - $paid,
            'charges' => $booking->charges->map(fn ($c) => [...$c->only('id', 'description', 'qty', 'unit_price', 'amount', 'category'), 'voided' => $voided($c)]),
            'payments' => $booking->payments->map(fn ($p) => [
                ...$p->only('id', 'kind', 'method', 'amount', 'reference', 'note'),
                'number' => $p->number(),
                'paid_on' => $p->paid_on->toDateString(),
                'voided' => $voided($p),
            ]),
            'methods' => config('billing.methods'),
            'categories' => config('billing.charge_categories'),
            'can' => ['bill' => $role->canBill($booking->type), 'owner' => $role->managesPrices()],
        ];
    }

    private static function row(Booking $b): array
    {
        return [
            ...$b->only('id', 'reference', 'type', 'status', 'name', 'phone', 'guests', 'total', 'time'),
            'date' => $b->date->toDateString(),
            'end_date' => $b->end_date?->toDateString(),
            'item' => $b->roomType?->name ?? $b->package?->name,
        ];
    }

    private static function rules(string $type): array
    {
        $date = fn () => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addYears(2)->toDateString()];

        $common = [
            'date' => $date(),
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{9,}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'guests' => ['required', 'integer', 'between:1,500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        return $common + match ($type) {
            'room' => [
                'end_date' => [...$date(), 'after:date', function ($attribute, $value, $fail) {
                    if (strtotime($value) - strtotime((string) request('date')) > 30 * 86400) {
                        $fail('A single booking can be 30 nights at most.');
                    }
                }],
                'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
                'package_id' => ['nullable', 'integer', 'exists:packages,id'],
                'rooms' => ['required', 'integer', 'between:1,5'],
                'children' => ['nullable', 'integer', 'between:0,20'],
            ],
            'dayout' => [
                'package_id' => ['required', 'integer', 'exists:packages,id'],
                'children' => ['nullable', 'integer', 'between:0,100'],
            ],
            'wedding' => ['package_id' => ['nullable', 'integer', 'exists:packages,id']],
            'table' => ['time' => ['required', 'in:'.implode(',', config('booking.table_times'))]],
        };
    }
}
