<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class AdminUserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagement,
    ) {}

    public function index(): Response
    {
        $users = User::query()
            ->withCount(['recipes', 'recipeLogs'])
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'is_admin' => (bool) $u->is_admin,
                'recipes_count' => $u->recipes_count,
                'recipe_logs_count' => $u->recipe_logs_count,
                'created_at' => $u->created_at?->toISOString(),
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $this->userManagement->normalizeEmail((string) $request->input('email', ''));
        $request->merge(['email' => $email]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'is_admin' => ['boolean'],
        ]);

        $user = $this->userManagement->createUser(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            isAdmin: (bool) ($validated['is_admin'] ?? false),
        );

        return back()->with('success', "Invited {$user->name} ({$user->email}) to Yum.");
    }

    public function toggleAdmin(User $user): RedirectResponse
    {
        try {
            $this->userManagement->setAdmin($user, ! $user->is_admin);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Updated role for {$user->name}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', Password::min(8)],
        ]);

        $this->userManagement->resetPassword($user, $validated['password']);

        return back()->with('success', "Password reset for {$user->name}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return back()->with('error', 'You cannot delete your own account while signed in.');
        }

        try {
            $this->userManagement->deleteUser($user);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Removed {$user->name}. Their shared recipes remain in the cookbook.");
    }
}
