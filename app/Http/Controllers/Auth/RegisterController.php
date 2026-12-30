<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginAttemptService;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagement,
        private readonly LoginAttemptService $loginAttempts,
    ) {}

    public function create(): Response
    {
        if (User::query()->exists()) {
            abort(403, 'Registration is closed. Ask an administrator to invite you.');
        }

        return Inertia::render('Auth/Register');
    }

    public function store(Request $request): RedirectResponse
    {
        if (User::query()->exists()) {
            abort(403, 'Registration is closed. Ask an administrator to invite you.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $email = $this->userManagement->normalizeEmail($validated['email']);
        if (User::query()->where('email', $email)->exists()) {
            abort(403, 'Registration is closed.');
        }

        $user = $this->userManagement->createUser(
            name: $validated['name'],
            email: $email,
            password: $validated['password'],
            isAdmin: true,
        );

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $this->loginAttempts->record($request, $email, 'success', 'password', null, $user->id);

        return redirect()->route('recipes.index')->with('success', 'Welcome to Yum! Your admin account is ready.');
    }
}
