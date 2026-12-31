<?php

namespace App\Core\Http\Controllers\Auth;

use App\Core\Services\LoginAttemptService;
use App\Core\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(UserManagementService $users): Response
    {
        return Inertia::render('core/auth/Login', [
            'registrationOpen' => $users->isRegistrationOpen(),
        ]);
    }

    public function store(
        Request $request,
        UserManagementService $users,
        LoginAttemptService $loginAttempts,
    ): RedirectResponse {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = $users->normalizeEmail($credentials['email']);
        $ip = $loginAttempts->resolveClientIp($request);
        $throttleKey = Str::transliterate("{$email}|{$ip}");

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $loginAttempts->record($request, $email, 'throttled', 'password', 'rate_limited');
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            $loginAttempts->record($request, $email, 'failed', 'password', 'invalid_credentials');

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $loginAttempts->record($request, $email, 'success', 'password', user: $request->user());

        return redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
