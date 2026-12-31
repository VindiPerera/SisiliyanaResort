<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Staff accounts, managed by the owner. Accounts are switched off, never deleted: receipts name them. */
class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Users', [
            'users' => User::orderBy('id')->get(['id', 'name', 'email', 'role', 'is_active']),
            'roles' => array_map(fn (Role $r) => $r->value, Role::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        User::create($this->data($request, null));

        return back()->with('success', 'Staff account added.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->data($request, $user);

        // The owner doing this stays an active owner, so there is always one.
        if ($user->is($request->user()) && ($data['role'] !== Role::Owner->value || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => 'You cannot remove your own owner access.']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        // Otherwise an owner changing their own password here would be signed out.
        if ($user->is($request->user())) {
            $request->user()->refresh();
        }

        return back()->with('success', 'Staff account saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);
        $request->user()->update(['password' => $data['password']]);
        // Signs out this account everywhere else.
        Auth::logoutOtherDevices($data['password']);
        $request->session()->regenerate();

        return back()->with('success', 'Password changed.');
    }

    private function data(Request $request, ?User $user): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', Password::min(10)],
        ]);
    }
}
