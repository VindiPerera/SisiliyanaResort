<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StorePhoto;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
use App\Models\RoomBlock;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Rooms', ['rooms' => RoomType::orderBy('id')->get()]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/RoomForm', ['room' => null]);
    }

    public function edit(RoomType $room): Response
    {
        return Inertia::render('Admin/RoomForm', ['room' => $room]);
    }

    public function store(Request $request, StorePhoto $photo): RedirectResponse
    {
        $data = $this->data($request);
        $slug = Str::slug($data['name']) ?: 'room';

        for ($base = $slug, $i = 2; RoomType::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        RoomType::create($data + ['slug' => $slug, 'photos' => array_map($photo, $request->file('new_photos', []))]);

        return redirect('/admin/rooms')->with('success', 'Room added.');
    }

    public function update(Request $request, RoomType $room, StorePhoto $photo): RedirectResponse
    {
        $data = $this->data($request);

        $highest = (int) DB::table('room_nights')->where('room_type_id', $room->id)->where('date', '>=', today()->toDateString())->max('unit');
        if ($data['quantity'] < $highest) {
            throw ValidationException::withMessages(['quantity' => "Room $highest of this type has bookings or blocks ahead, so keep at least $highest."]);
        }

        // Only paths the room already has can be kept, so no other file can be named.
        $kept = array_values(array_intersect($room->photos ?? [], $request->input('keep', [])));
        $removed = array_diff($room->photos ?? [], $kept);

        $room->update($data + ['photos' => [...$kept, ...array_map($photo, $request->file('new_photos', []))]]);
        StorePhoto::delete(...$removed);

        return redirect('/admin/rooms')->with('success', 'Room saved.');
    }

    public function destroy(RoomType $room): RedirectResponse
    {
        if (Booking::where('room_type_id', $room->id)->exists()) {
            throw ValidationException::withMessages(['delete' => 'This room has bookings. Untick “Show on website” to hide it instead.']);
        }

        if (Package::where('room_type_id', $room->id)->exists()) {
            throw ValidationException::withMessages(['delete' => 'Delete this room’s packages first.']);
        }

        // Blocks take their nights with them.
        RoomBlock::where('room_type_id', $room->id)->delete();
        $room->delete();
        StorePhoto::delete(...($room->photos ?? []));

        return redirect('/admin/rooms')->with('success', 'Room deleted.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'bed' => ['required', 'string', 'max:80'],
            'sleeps' => ['required', 'integer', 'between:1,30'],
            'quantity' => ['required', 'integer', 'between:0,100'],
            'price' => ['nullable', 'integer', 'between:1,10000000'],
            'summary' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'amenities' => ['nullable', 'string', 'max:2000'],
            'tags' => ['array'],
            'tags.*' => ['in:couple,family,suite,view'],
            'is_published' => ['required', 'boolean'],
            'new_photos' => ['array', 'max:8'],
            'new_photos.*' => StorePhoto::RULES,
        ]);
        unset($data['new_photos']);

        return [
            ...$data,
            'tags' => $data['tags'] ?? [],
            'amenities' => array_values(array_filter(array_map('trim', explode("\n", $data['amenities'] ?? '')))),
        ];
    }
}
