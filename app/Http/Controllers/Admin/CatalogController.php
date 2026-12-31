<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Prices, room counts and capacity. Owner only. */
class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->role->managesPrices(), 403);

        return Inertia::render('Admin/Catalog', ['rooms' => RoomType::orderBy('id')->get(), 'packages' => Package::orderBy('id')->get()]);
    }

    public function room(Request $request, RoomType $room): RedirectResponse
    {
        abort_unless($request->user()->role->managesPrices(), 403);
        $room->update($request->validate([
            'price' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'quantity' => ['required', 'integer', 'between:0,100'],
        ]));

        return back()->with('success', "{$room->name} saved.");
    }

    public function package(Request $request, Package $package): RedirectResponse
    {
        abort_unless($request->user()->role->managesPrices(), 403);
        $package->update($request->validate([
            'price' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'capacity' => ['nullable', 'integer', 'between:0,1000'],
            'text' => ['required', 'string', 'max:255'],
        ]));

        return back()->with('success', "{$package->name} saved.");
    }
}
