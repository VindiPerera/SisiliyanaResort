<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'resort' => fn () => config('resort'),
            'staff' => fn () => $request->user() ? [
                'name' => $request->user()->name,
                'prices' => $request->user()->role->managesPrices(),
                'accounts' => $request->user()->role->seesAccounts(),
                'customers' => $request->user()->role->bookingTypes() !== [],
                'calendar' => in_array('room', $request->user()->role->bookingTypes(), true),
                'housekeeping' => $request->user()->role->cleansRooms(),
            ] : null,
            'flash' => fn () => ['success' => $request->hasSession() ? $request->session()->get('success') : null],
        ];
    }
}
