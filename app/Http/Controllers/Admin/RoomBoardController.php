<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CreateBooking;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RoomBlock;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The rooms themselves: which are free, which are out of use and which need cleaning. */
class RoomBoardController extends Controller
{
    private const DAYS = 14;

    public function calendar(Request $request): Response
    {
        $role = $request->user()->role;
        abort_unless(in_array('room', $role->bookingTypes(), true), 403);
        $from = CarbonImmutable::parse($request->validate(['from' => ['nullable', 'date_format:Y-m-d']])['from'] ?? today()->toDateString());
        $days = array_map(fn ($i) => $from->addDays($i)->toDateString(), range(0, self::DAYS - 1));

        $cells = DB::table('room_nights')
            ->leftJoin('bookings', 'bookings.id', '=', 'room_nights.booking_id')
            ->leftJoin('room_blocks', 'room_blocks.id', '=', 'room_nights.room_block_id')
            ->whereIn('room_nights.date', $days)
            ->get(['room_nights.room_type_id', 'room_nights.unit', 'room_nights.date', 'booking_id', 'bookings.name', 'bookings.status', 'room_blocks.reason'])
            ->mapWithKeys(fn ($n) => ["{$n->room_type_id}-{$n->unit}-{$n->date}" => ['booking' => $n->booking_id, 'label' => $n->name ?? $n->reason, 'status' => $n->status ?? 'blocked']]);

        return Inertia::render('Admin/Calendar', [
            'days' => $days,
            'rooms' => RoomType::orderBy('id')->get(['id', 'name', 'quantity']),
            'cells' => (object) $cells->all(),
            'blocks' => RoomBlock::with('roomType:id,name')->whereDate('to', '>', today())->orderBy('from')->get()
                ->map(fn (RoomBlock $b) => ['id' => $b->id, 'room' => "{$b->roomType->name} {$b->unit}", 'from' => $b->from->toDateString(), 'to' => $b->to->toDateString(), 'reason' => $b->reason]),
            'canEdit' => $role->handlesRooms(),
        ]);
    }

    public function block(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role->handlesRooms(), 403);
        $data = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'unit' => ['required', 'integer', 'min:1'],
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'to' => ['required', 'date_format:Y-m-d', 'after:from', 'before_or_equal:'.today()->addYear()->toDateString()],
            'reason' => ['required', 'string', 'max:150'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $type = RoomType::lockForUpdate()->findOrFail($data['room_type_id']);
            $nights = CreateBooking::nights($data['from'], $data['to']);

            if (! in_array((int) $data['unit'], CreateBooking::freeUnits($type, $nights, lock: true), true)) {
                throw ValidationException::withMessages(['unit' => 'That room is booked or blocked on some of those nights. Move the booking first.']);
            }

            $block = RoomBlock::create($data + ['created_by' => $request->user()->id]);
            DB::table('room_nights')->insert(array_map(fn ($night) => ['room_block_id' => $block->id, 'room_type_id' => $type->id, 'unit' => $data['unit'], 'date' => $night], $nights));
        });

        return back()->with('success', 'Room blocked.');
    }

    public function unblock(Request $request, RoomBlock $block): RedirectResponse
    {
        abort_unless($request->user()->role->handlesRooms(), 403);
        $block->delete();

        return back()->with('success', 'Room is available again.');
    }

    public function housekeeping(Request $request): Response
    {
        abort_unless($request->user()->role->cleansRooms(), 403);
        $today = today()->toDateString();
        $dirty = DB::table('dirty_rooms')->get()->keyBy(fn ($d) => "{$d->room_type_id}-{$d->unit}");
        $nights = DB::table('room_nights')->where('date', $today)->get()->keyBy(fn ($n) => "{$n->room_type_id}-{$n->unit}");
        $inHouse = Booking::where('type', 'room')->where('status', 'checked_in')->get()
            ->flatMap(fn (Booking $b) => array_map(fn ($u) => "{$b->room_type_id}-$u", $b->units()))->flip();
        $arriving = Booking::where('type', 'room')->whereDate('date', $today)->whereIn('status', ['pending', 'confirmed'])->pluck('id')->flip();

        return Inertia::render('Admin/Housekeeping', [
            'rooms' => RoomType::orderBy('id')->get()->flatMap(fn (RoomType $type) => array_map(function ($unit) use ($type, $dirty, $nights, $inHouse, $arriving) {
                $key = "{$type->id}-$unit";
                $night = $nights->get($key);

                return [
                    'room_type_id' => $type->id, 'unit' => $unit, 'name' => "{$type->name} $unit",
                    'dirty' => $dirty->has($key),
                    'state' => match (true) {
                        $inHouse->has($key) => 'Occupied',
                        (bool) $night?->room_block_id => 'Out of use',
                        $night && $arriving->has($night->booking_id) => 'Guest arriving today',
                        default => 'Vacant',
                    },
                ];
            }, $type->quantity > 0 ? range(1, $type->quantity) : []))->values(),
        ]);
    }

    public function mark(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role->cleansRooms(), 403);
        $data = $request->validate(['room_type_id' => ['required', 'integer', 'exists:room_types,id'], 'unit' => ['required', 'integer', 'between:1,100'], 'dirty' => ['required', 'boolean']]);
        $room = ['room_type_id' => $data['room_type_id'], 'unit' => $data['unit']];

        $data['dirty'] ? DB::table('dirty_rooms')->insertOrIgnore($room + ['since' => now()]) : DB::table('dirty_rooms')->where($room)->delete();

        return back();
    }
}
