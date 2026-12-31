<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StorePhoto;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PackageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Packages', ['packages' => Package::orderBy('kind')->orderBy('id')->get()]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/PackageForm', ['item' => null, 'rooms' => self::rooms()]);
    }

    public function edit(Package $package): Response
    {
        return Inertia::render('Admin/PackageForm', ['item' => $package, 'rooms' => self::rooms()]);
    }

    public function store(Request $request, StorePhoto $photo): RedirectResponse
    {
        $data = $this->data($request);
        Package::create($data + [
            'photo' => $request->file('photo') ? $photo($request->file('photo')) : null,
            'photos' => array_map($photo, $request->file('new_photos', [])),
        ]);

        return redirect('/admin/packages')->with('success', 'Package added.');
    }

    public function update(Request $request, Package $package, StorePhoto $photo): RedirectResponse
    {
        $data = $this->data($request);

        // Past bookings must keep meaning the same thing.
        if ($data['kind'] !== $package->kind && Booking::where('package_id', $package->id)->exists()) {
            throw ValidationException::withMessages(['kind' => 'This package has bookings, so its type cannot change.']);
        }

        if ($file = $request->file('photo')) {
            $old = $package->photo;
            $data['photo'] = $photo($file);
        }

        // Only paths the package already has can be kept, so no other file can be named.
        $kept = array_values(array_intersect($package->photos ?? [], $request->input('keep', [])));
        $removed = array_diff($package->photos ?? [], $kept);
        $data['photos'] = [...$kept, ...array_map($photo, $request->file('new_photos', []))];

        $package->update($data);
        StorePhoto::delete($old ?? null, ...$removed);

        return redirect('/admin/packages')->with('success', 'Package saved.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if (Booking::where('package_id', $package->id)->exists()) {
            throw ValidationException::withMessages(['delete' => 'This package has bookings. Untick “Show on website” to hide it instead.']);
        }

        $package->delete();
        StorePhoto::delete($package->photo, ...($package->photos ?? []));

        return redirect('/admin/packages')->with('success', 'Package deleted.');
    }

    private static function rooms()
    {
        return RoomType::orderBy('id')->get(['id', 'name']);
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'kind' => ['required', 'in:room,dayout,pool,wedding,special'],
            'room_type_id' => ['nullable', 'required_if:kind,room', 'integer', 'exists:room_types,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'min_nights' => ['nullable', 'integer', 'between:1,30'],
            'max_guests' => ['nullable', 'integer', 'between:1,30'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('valid_from') ? ['after_or_equal:valid_from'] : [])],
            'new_photos' => ['array', 'max:8'],
            'new_photos.*' => StorePhoto::RULES,
            'name' => ['required', 'string', 'max:80'],
            'text' => ['required', 'string', 'max:255'],
            'price' => ['nullable', 'integer', 'between:1,10000000'],
            'unit' => ['required', 'in:'.match ($request->input('kind')) {
                'room' => 'per night,per stay',
                'pool' => 'per hour,per person per hour',
                default => 'per person,per adult,per couple,per plate',
            }],
            'hours' => ['nullable', 'string', 'max:60'],
            'capacity' => ['nullable', 'integer', 'between:0,1000'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'includes' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['required', 'boolean'],
            'photo' => ['nullable', ...StorePhoto::RULES],
        ]);
        unset($data['photo'], $data['new_photos']);

        // A left-over date would hide a package that is no longer a special.
        if ($data['kind'] !== 'special') {
            $data['event_date'] = null;
        }

        // Room-only settings mean nothing on other kinds.
        if ($data['kind'] !== 'room') {
            $data = ['room_type_id' => null, 'min_nights' => null, 'max_guests' => null] + $data;
        }

        // One line each: "Lunch: Buffet", or just "Pool" for a tick.
        $includes = [];
        foreach (array_filter(array_map('trim', explode("\n", $data['includes'] ?? ''))) as $line) {
            [$item, $value] = array_pad(array_map('trim', explode(':', $line, 2)), 2, '✓');
            $includes[$item] = $value;
        }

        return ['includes' => $includes ?: null] + $data;
    }
}
