<?php

namespace App\Http\Controllers;

use App\Actions\CreateBooking;
use App\Models\Booking;
use App\Models\Package;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function rooms(Request $request): Response
    {
        $search = $request->only('check_in', 'check_out', 'guests', 'rooms', 'type');
        $results = null;

        if ($request->filled('check_in')) {
            $request->validate(self::dateRules('check_in') + [
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in', 'before_or_equal:'.now()->addYear()->addMonth()->toDateString()],
                'rooms' => ['nullable', 'integer', 'between:1,5'],
            ]);
            $nights = CreateBooking::nights($search['check_in'], $search['check_out']);
            abort_if(count($nights) > 30, 422);
            $results = RoomType::orderBy('id')->get()->map(fn (RoomType $type) => [
                ...$type->only('id', 'slug', 'name', 'bed', 'sleeps', 'price'),
                'free' => count(CreateBooking::freeUnits($type, $nights)),
                'nights' => count($nights),
            ]);
        }

        return Inertia::render('Book/Rooms', ['search' => (object) $search, 'results' => $results]);
    }

    public function form(string $kind, Request $request): Response
    {
        return Inertia::render('Book/Request', [
            'kind' => $kind,
            'packages' => Package::where('kind', $kind === 'day-out' ? 'dayout' : $kind)->orderBy('id')->get(['id', 'name', 'price', 'unit']),
            'times' => config('booking.table_times'),
            'preset' => (object) $request->only('date', 'guests', 'package'),
        ]);
    }

    public function store(string $kind, Request $request, CreateBooking $create): RedirectResponse
    {
        $booking = match ($kind) {
            'room' => $create->room($request->validate(self::rules('room'))),
            'day-out' => $create->dayout($request->validate(self::rules('dayout'))),
            'wedding' => $create->wedding($request->validate(self::rules('wedding'))),
            'table' => $create->table($request->validate(self::rules('table'))),
        };

        // Shown once from the session, so booking details are never reachable by guessing an address.
        return redirect('/book/done')->with('booking', self::summary($booking));
    }

    public function done(): Response|RedirectResponse
    {
        $booking = session('booking');

        return $booking ? Inertia::render('Book/Done', ['booking' => $booking]) : redirect('/');
    }

    public static function summary(Booking $booking): array
    {
        return [
            ...$booking->only('reference', 'type', 'name', 'guests', 'children', 'rooms', 'time', 'total'),
            'date' => $booking->date->toDateString(),
            'end_date' => $booking->end_date?->toDateString(),
            'item' => $booking->roomType?->name ?? $booking->package?->name,
        ];
    }

    /** Validation shared by the website and the portal. */
    public static function rules(string $type): array
    {
        $common = self::dateRules('date') + [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{9,}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'guests' => ['required', 'integer', 'between:1,500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        return $common + match ($type) {
            'room' => [
                'end_date' => ['required', 'date_format:Y-m-d', 'after:date', 'before_or_equal:'.now()->addYear()->addMonth()->toDateString(),
                    function ($attribute, $value, $fail) {
                        if (strtotime($value) - strtotime((string) request('date')) > 30 * 86400) {
                            $fail('For stays over 30 nights, please call us.');
                        }
                    }],
                'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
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

    private static function dateRules(string $field): array
    {
        return [$field => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addYears(2)->toDateString()]];
    }
}
