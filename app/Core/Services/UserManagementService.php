<?php

namespace App\Core\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserManagementService
{
    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function registrationMode(): string
    {
        $mode = (string) config('app_manifest.auth.mode', 'invite_only');

        return in_array($mode, ['invite_only', 'open', 'none'], true) ? $mode : 'invite_only';
    }

    public function isRegistrationOpen(): bool
    {
        if (! User::query()->exists()) {
            return true;
        }

        return $this->registrationMode() === 'open';
    }

    public function findByEmail(string $email): ?User
    {
        $normalized = $this->normalizeEmail($email);

        return User::query()
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->first();
    }

    public function adminCount(): int
    {
        return User::query()->where('is_admin', true)->count();
    }

    public function isLastAdmin(User $user): bool
    {
        return (bool) $user->is_admin && $this->adminCount() <= 1;
    }

    public function createUser(
        string $name,
        string $email,
        ?string $password = null,
        ?bool $isAdmin = null,
        bool $markEmailVerified = true,
    ): User {
        $isFirstUser = ! User::query()->exists();
        $normalizedEmail = $this->normalizeEmail($email);

        $attributes = [
            'name' => trim($name) !== '' ? trim($name) : Str::before($normalizedEmail, '@'),
            'email' => $normalizedEmail,
            'password' => Hash::make($password ?? Str::random(32)),
            'is_admin' => $isFirstUser ? true : (bool) ($isAdmin ?? false),
        ];

        $user = new User();
        $user->forceFill($attributes);
        if ($markEmailVerified) {
            $user->forceFill(['email_verified_at' => now()]);
        }
        $user->save();

        return $user;
    }

    public function updateUser(User $user, string $name, string $email, bool $isAdmin): User
    {
        $normalizedEmail = $this->normalizeEmail($email);

        if (! $isAdmin && $this->isLastAdmin($user)) {
            throw new DomainException('At least one administrator must remain.');
        }

        $emailChanged = $this->normalizeEmail((string) $user->email) !== $normalizedEmail;

        $user->forceFill([
            'name' => trim($name),
            'email' => $normalizedEmail,
            'is_admin' => $isAdmin,
            'email_verified_at' => $emailChanged ? now() : $user->email_verified_at,
        ])->save();

        return $user;
    }

    public function resetPassword(User $user, string $newPassword, bool $revokeSessions = true): User
    {
        $user->forceFill([
            'password' => Hash::make($newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        if ($revokeSessions && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return $user;
    }

    public function setAdmin(User $user, bool $isAdmin): User
    {
        if (! $isAdmin && $this->isLastAdmin($user)) {
            throw new DomainException('At least one administrator must remain.');
        }

        $user->forceFill(['is_admin' => $isAdmin])->save();

        return $user;
    }

    public function assertCanDeleteUser(User $user, ?User $actingUser = null): void
    {
        if ($actingUser && $actingUser->id === $user->id) {
            throw new DomainException('You cannot delete your own active account.');
        }

        if ($this->isLastAdmin($user)) {
            throw new DomainException('At least one administrator must remain.');
        }
    }

    public function deleteUser(User $user, ?User $actingUser = null): void
    {
        $this->assertCanDeleteUser($user, $actingUser);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $user->delete();
    }
}
