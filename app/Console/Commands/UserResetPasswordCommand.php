<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Console\Command;

class UserResetPasswordCommand extends Command
{
    protected $signature = 'user:reset-password
        {email : Email address of the user}
        {--password= : New password (min 8 characters)}';

    protected $description = 'Reset a user password';

    public function handle(UserManagementService $service): int
    {
        $email = $service->normalizeEmail((string) $this->argument('email'));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("User [{$email}] not found.");

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('New password (min 8 chars)'));
        if (mb_strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $service->resetPassword($user, $password);
        $this->info("Password updated for [{$user->email}].");

        return self::SUCCESS;
    }
}
