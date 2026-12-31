<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeStatus;
use App\Actions\CreateBooking;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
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
                'Pool bookings today' => $query()->where('type', 'pool')->whereDate('date', $today)->whereIn('status', Booking::ACTIVE)->count(),
                'Upcoming weddings' => $query()->where('type', 'wedding')->whereDate('date', '>=', $today)->where('status', 'confirmed')->count(),
            ],
            'lists' => collect([
                'Arriving today' => $query()->whereDate('date', $today)->whereIn('status', ['pending', 'confirmed']),
                'Late to leave' => $query()->where('type', 'room')->where('status', 'checked_in')->whereDate('end_date', '<', $today),
                'Due to leave today' => $query()->where('type', 'room')->where('status', 'checked_in')->whereDate('end_date', $today),
                'Date has passed: update these' => $query()->whereIn('status', ['pending', 'confirmed'])->whereDate('date', '<', $today),
                'Waiting for confirmation' => $query()->where('status', 'pending')->whereDate('date', '>', $today),
            ])->map(fn ($q) => $q->with('roomType:id,name', 'package:id,name')->orderBy('date')->limit(50)->get()->map(self::row(...)))->filter->isNotEmpty(),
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
        $customer = $request->integer('customer') ? Customer::find($request->integer('customer')) : null;

        return $this->form($request, null, [
            ...($customer?->only('name', 'phone', 'email') ?? []),
            ...array_filter($request->only('type', 'date', 'room_type_id', 'unit'), 'is_string'),
        ]);
    }

    public function edit(Request $request, Booking $booking): Response
    {
        abort_unless($request->user()->role->canChange($booking->type) && in_array($booking->status, Booking::EDITABLE, true), 403);

        return $this->form($request, $booking, [
            ...$booking->only('type', 'room_type_id', 'package_id', 'rooms', 'time', 'start_hour', 'hours', 'guests', 'children', 'name', 'phone', 'email', 'notes', 'status'),
            'date' => $booking->date->toDateString(),
            'end_date' => $booking->end_date?->toDateString(),
        ]);
    }

    private function form(Request $request, ?Booking $booking, array $values): Response
    {
        return Inertia::render('Admin/NewBooking', [
            'types' => array_values(array_filter($request->user()->role->bookingTypes(), $request->user()->role->canChange(...))),
            'roomTypes' => RoomType::orderBy('id')->get(['id', 'name', 'quantity']),
            'packages' => Package::orderBy('id')->get(['id', 'name', 'kind', 'room_type_id', 'price', 'unit']),
            'times' => config('booking.table_times'),
            'poolHours' => [config('booking.pool_open'), config('booking.pool_close')],
            'editing' => $booking?->only('id', 'reference'),
            'values' => (object) array_map(fn ($v) => $v === null ? '' : (string) $v, $values),
        ]);
    }

    /** Phone and walk-in bookings, so online availability stays true. */
    public function store(Request $request, CreateBooking $create, ChangeStatus $change): RedirectResponse
    {
        $type = $request->validate(['type' => ['required', 'in:room,dayout,pool,wedding,table']])['type'];
        abort_unless($request->user()->role->canChange($type), 403);
        $data = self::typed($request->validate(self::rules($type))) + ['source' => 'staff'];
        $walkIn = $request->boolean('walk_in') && in_array($type, ['room', 'dayout', 'pool'], true) && $data['date'] === today()->toDateString();

        $booking = DB::transaction(function () use ($create, $change, $type, $data, $walkIn) {
            $booking = $create->{$type}($data);
            $booking->log('Booking made');

            // The guest is at the desk: confirm and check in at once.
            if ($walkIn) {
                $change($booking, 'confirmed');
                $change($booking, 'checked_in');
            }

            return $booking;
        });

        return redirect("/admin/bookings/{$booking->id}")->with('success', $walkIn ? 'Guest checked in.' : 'Booking saved as pending.');
    }

    /** New dates, room, numbers or guest details. Availability is checked again. */
    public function reschedule(Request $request, Booking $booking, CreateBooking $create): RedirectResponse
    {
        abort_unless($request->user()->role->canChange($booking->type), 403);

        if (! in_array($booking->status, Booking::EDITABLE, true)) {
            throw ValidationException::withMessages(['status' => 'This booking is closed and cannot be changed.']);
        }

        $data = self::typed($request->validate(self::rules($booking->type, $booking)));
        $reprice = $request->boolean('reprice');
        $summary = fn (Booking $b) => implode(', ', array_filter([
            $b->date->toDateString().($b->end_date ? ' to '.$b->end_date->toDateString() : ''), $b->time,
            $b->roomType()->value('name') ?? $b->package()->value('name'), $b->units() ? 'room '.implode('+', $b->units()) : null,
            "{$b->guests}+{$b->children} guests", $b->total === null ? 'no price' : 'LKR '.number_format($b->total),
        ]));
        $before = $summary($booking);

        DB::transaction(function () use ($create, $booking, $data, $reprice, $summary, $before) {
            $rooms = fn (Booking $b) => array_map(fn ($u) => "{$b->room_type_id}-$u", $b->units());
            $old = $booking->status === 'checked_in' ? $rooms($booking) : [];
            $changed = $create->{$booking->type}($data, $booking, $reprice);

            // A guest moved mid-stay leaves a used room behind.
            foreach (array_diff($old, $rooms($changed)) as $left) {
                [$type, $unit] = explode('-', $left);
                DB::table('dirty_rooms')->insertOrIgnore(['room_type_id' => $type, 'unit' => $unit, 'since' => now()]);
            }
            $changed->log("Changed: $before → ".$summary($changed));
        });

        return redirect("/admin/bookings/{$booking->id}")->with('success', 'Booking changed.');
    }

    public function show(Request $request, Booking $booking): Response
    {
        $role = $request->user()->role;
        abort_unless(in_array($booking->type, $role->bookingTypes(), true), 403);

        return Inertia::render('Admin/Booking', [
            'booking' => [
                ...self::row($booking), ...$booking->only('email', 'notes', 'staff_notes', 'children', 'rooms', 'source', 'customer_id'),
                'units' => $booking->units(), 'created' => $booking->created_at->format('j M Y, g:i a'),
                'editable' => in_array($booking->status, Booking::EDITABLE, true),
            ],
            'next' => $role->canChange($booking->type) ? $booking->next() : [],
            'history' => $booking->events()->with('user:id,name')->get()->map(fn ($e) => [$e->created_at->format('j M, g:i a'), $e->user?->name ?? 'System', $e->action]),
            'canEdit' => $role->canChange($booking->type),
            'billing' => self::billing($booking, $role),
        ]);
    }

    public function status(Request $request, Booking $booking, ChangeStatus $change): RedirectResponse
    {
        abort_unless($request->user()->role->canChange($booking->type), 403);
        $data = $request->validate(['status' => ['required', 'string'], 'reason' => ['nullable', 'string', 'max:200']]);
        $change($booking, $data['status'], $data['reason'] ?? null);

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

            if ($current->wasChanged('total')) {
                $current->log('Price set to '.($total === null ? 'not agreed' : 'LKR '.number_format((int) $total)));
            }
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

    public static function row(Booking $b): array
    {
        return [
            ...$b->only('id', 'reference', 'type', 'status', 'name', 'phone', 'guests', 'total'),
            'time' => $b->timeLabel(),
            'date' => $b->date->toDateString(),
            'end_date' => $b->end_date?->toDateString(),
            'item' => $b->roomType?->name ?? $b->package?->name,
        ];
    }

    /** Form values arrive as text; room numbers are compared strictly, and an empty children box means none. */
    private static function typed(array $data): array
    {
        if (array_key_exists('unit', $data)) {
            $data['unit'] = $data['unit'] === null ? null : (int) $data['unit'];
        }

        if (array_key_exists('children', $data)) {
            $data['children'] = (int) $data['children'];
        }

        return $data;
    }

    private static function rules(string $type, ?Booking $booking = null): array
    {
        // A booking already under way keeps its own start date.
        $earliest = $booking && $booking->date->lt(today()) ? $booking->date->toDateString() : 'today';
        $date = fn (string $from) => ['required', 'date_format:Y-m-d', "after_or_equal:$from", 'before_or_equal:'.now()->addYears(2)->toDateString()];

        $common = [
            'date' => [...$date($earliest), ...($booking?->status === 'checked_in' ? ['in:'.$booking->date->toDateString()] : [])],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{9,}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'guests' => ['required', 'integer', 'between:1,500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        return $common + match ($type) {
            'room' => [
                'end_date' => [...$date($booking?->status === 'checked_in' ? 'today' : $earliest), 'after:date', function ($attribute, $value, $fail) {
                    if (strtotime($value) - strtotime((string) request('date')) > 30 * 86400) {
                        $fail('A single booking can be 30 nights at most.');
                    }
                }],
                'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
                'package_id' => ['nullable', 'integer', 'exists:packages,id'],
                'rooms' => ['required', 'integer', 'between:1,5'],
                'unit' => ['nullable', 'integer', 'min:1', 'exclude_unless:rooms,1'],
                'children' => ['nullable', 'integer', 'between:0,20'],
            ],
            'dayout' => [
                'package_id' => ['required', 'integer', 'exists:packages,id'],
                'children' => ['nullable', 'integer', 'between:0,100'],
            ],
            'pool' => [
                'package_id' => ['required', 'integer', 'exists:packages,id'],
                'start_hour' => ['required', 'integer', 'between:0,23'],
                'hours' => ['required', 'integer', 'between:1,24'],
                'children' => ['nullable', 'integer', 'between:0,100'],
            ],
            'wedding' => ['package_id' => ['nullable', 'integer', 'exists:packages,id']],
            'table' => ['time' => ['required', 'in:'.implode(',', config('booking.table_times'))]],
        };
    }
}
