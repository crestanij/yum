<?php

namespace App\Core\Http\Controllers\Admin;

use App\Core\Services\UserManagementService;
use App\Models\User;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(UserManagementService $users): Response
    {
        $relations = config('app_manifest.user_owned_relations', []);
        if (! is_array($relations)) {
            $relations = [];
        }

        $query = User::query()->orderByDesc('is_admin')->orderBy('id');
        if ($relations !== []) {
            $query->withCount(array_keys($relations));
        }

        $allUsers = $query->get();

        $totalActivity = 0;
        $userRows = $allUsers->map(function (User $user) use ($relations, &$totalActivity): array {
            $counts = [];
            foreach ($relations as $relation => $label) {
                $attr = \Illuminate\Support\Str::snake($relation).'_count';
                $count = (int) ($user->getAttribute($attr) ?? 0);
                $counts[] = ['label' => (string) $label, 'count' => $count];
                $totalActivity += $count;
            }

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_admin' => (bool) $user->is_admin,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'owned_counts' => $counts,
            ];
        })->all();

        return Inertia::render('core/admin/Users', [
            'users' => $userRows,
            'stats' => [
                'total_users' => $allUsers->count(),
                'admin_count' => $allUsers->where('is_admin', true)->count(),
                'domain_activity' => $totalActivity,
                'registration_mode' => $users->registrationMode(),
            ],
        ]);
    }

    public function store(Request $request, UserManagementService $users): RedirectResponse
    {
        $request->merge([
            'email' => $users->normalizeEmail((string) $request->input('email', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'is_admin' => ['boolean'],
        ]);

        $user = $users->createUser(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            isAdmin: (bool) ($validated['is_admin'] ?? false),
            markEmailVerified: true,
        );

        return back()->with('success', "Created account for {$user->email}.");
    }

    public function update(Request $request, User $user, UserManagementService $users): RedirectResponse
    {
        $request->merge([
            'email' => $users->normalizeEmail((string) $request->input('email', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'is_admin' => ['required', 'boolean'],
        ]);

        try {
            $users->updateUser($user, $validated['name'], $validated['email'], (bool) $validated['is_admin']);
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['is_admin' => $e->getMessage()]);
        }

        return back()->with('success', "Updated account for {$user->email}.");
    }

    public function resetPassword(Request $request, User $user, UserManagementService $users): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $users->resetPassword($user, $validated['password'], revokeSessions: true);

        return back()->with('success', "Password reset and active sessions revoked for {$user->email}.");
    }

    public function destroy(Request $request, User $user, UserManagementService $users): RedirectResponse
    {
        try {
            $users->deleteUser($user, actingUser: $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Deleted account {$user->email}.");
    }
}
