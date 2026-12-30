<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class UserManagementService
{
    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function createUser(string $name, string $email, string $password, ?bool $isAdmin = null): User
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $isFirstUser = ! User::query()->exists();

        return User::query()->create([
            'name' => trim($name),
            'email' => $normalizedEmail,
            'password' => Hash::make($password),
            'is_admin' => $isFirstUser ? true : (bool) $isAdmin,
        ]);
    }

    public function resetPassword(User $user, string $newPassword): User
    {
        $user->forceFill([
            'password' => Hash::make($newPassword),
        ])->save();

        return $user;
    }

    public function setAdmin(User $user, bool $isAdmin): User
    {
        if (! $isAdmin && $user->is_admin && User::query()->where('is_admin', true)->count() <= 1) {
            throw new InvalidArgumentException('Cannot revoke admin privileges from the last remaining administrator.');
        }

        $user->forceFill(['is_admin' => $isAdmin])->save();

        return $user;
    }

    public function deleteUser(User $user): void
    {
        if ($user->is_admin && User::query()->where('is_admin', true)->count() <= 1) {
            throw new InvalidArgumentException('Cannot delete the last remaining administrator.');
        }

        $user->delete();
    }
}
