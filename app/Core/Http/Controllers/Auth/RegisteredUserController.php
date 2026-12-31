<?php

namespace App\Core\Http\Controllers\Auth;

use App\Core\Services\LoginAttemptService;
use App\Core\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(UserManagementService $users): Response|RedirectResponse
    {
        if (! $users->isRegistrationOpen()) {
            return redirect()->route('login')->with('status', 'Registration is invite-only. Ask an administrator to create your account.');
        }

        return Inertia::render('core/auth/Register');
    }

    public function store(
        Request $request,
        UserManagementService $users,
        LoginAttemptService $loginAttempts,
    ): RedirectResponse {
        if (! $users->isRegistrationOpen()) {
            abort(403, 'Registration is invite-only.');
        }

        $request->merge([
            'email' => $users->normalizeEmail((string) $request->input('email', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $users->createUser(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            markEmailVerified: true,
        );

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $loginAttempts->record($request, $user->email, 'success', 'password', user: $user);

        return redirect('/');
    }
}
