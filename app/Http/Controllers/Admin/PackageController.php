<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StorePhoto;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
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
        return Inertia::render('Admin/PackageForm', ['item' => null]);
    }

    public function edit(Package $package): Response
    {
        return Inertia::render('Admin/PackageForm', ['item' => $package]);
    }

    public function store(Request $request, StorePhoto $photo): RedirectResponse
    {
        $data = $this->data($request);
        Package::create($data + ['photo' => $request->file('photo') ? $photo($request->file('photo')) : null]);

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

        $package->update($data);
        StorePhoto::delete($old ?? null);

        return redirect('/admin/packages')->with('success', 'Package saved.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if (Booking::where('package_id', $package->id)->exists()) {
            throw ValidationException::withMessages(['delete' => 'This package has bookings. Untick “Show on website” to hide it instead.']);
        }

        $package->delete();
        StorePhoto::delete($package->photo);

        return redirect('/admin/packages')->with('success', 'Package deleted.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'kind' => ['required', 'in:dayout,wedding,special'],
            'name' => ['required', 'string', 'max:80'],
            'text' => ['required', 'string', 'max:255'],
            'price' => ['nullable', 'integer', 'between:1,10000000'],
            'unit' => ['required', 'in:per person,per adult,per couple,per plate'],
            'hours' => ['nullable', 'string', 'max:60'],
            'capacity' => ['nullable', 'integer', 'between:0,1000'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'includes' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['required', 'boolean'],
            'photo' => ['nullable', ...StorePhoto::RULES],
        ]);
        unset($data['photo']);

        // One line each: "Lunch: Buffet", or just "Pool" for a tick.
        $includes = [];
        foreach (array_filter(array_map('trim', explode("\n", $data['includes'] ?? ''))) as $line) {
            [$item, $value] = array_pad(array_map('trim', explode(':', $line, 2)), 2, '✓');
            $includes[$item] = $value;
        }

        return ['includes' => $includes ?: null] + $data;
    }
}
