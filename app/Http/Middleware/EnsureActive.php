<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A switched-off account is signed out at its next click, not when its session happens to end. */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect('/admin/login');
        }

        return $next($request);
    }
}
