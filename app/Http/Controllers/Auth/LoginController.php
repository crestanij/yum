<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginAttemptService;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagement,
        private readonly LoginAttemptService $loginAttempts,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canRegister' => ! User::query()->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);

        $email = $this->userManagement->normalizeEmail($validated['email']);
        $ip = $this->loginAttempts->resolveClientIp($request);
        $throttleKey = sha1($email.'|'.$ip);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->loginAttempts->record($request, $email, 'throttled', 'password', 'rate_limited');

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $remember = (bool) ($validated['remember'] ?? true);

        if (! Auth::attempt(['email' => $email, 'password' => $validated['password']], $remember)) {
            RateLimiter::hit($throttleKey, 60);
            $this->loginAttempts->record($request, $email, 'failed', 'password', 'invalid_credentials');

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $this->loginAttempts->record($request, $email, 'success', 'password', null, Auth::id());

        return redirect()->intended(route('recipes.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
