<?php

namespace App\Core\Console\Commands;

use App\Core\Services\UserManagementService;
use Illuminate\Console\Command;

class UserResetPasswordCommand extends Command
{
    protected $signature = 'user:reset-password {email : User email address} {--password= : New password (min 8 chars)}';

    protected $description = 'Reset a user password and revoke all active sessions';

    public function handle(UserManagementService $users): int
    {
        $user = $users->findByEmail((string) $this->argument('email'));
        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('New password (min 8 chars)'));
        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $users->resetPassword($user, $password, revokeSessions: true);
        $this->info("Password reset and active sessions revoked for {$user->email}.");

        return self::SUCCESS;
    }
}
