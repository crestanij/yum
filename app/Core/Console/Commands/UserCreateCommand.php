<?php

namespace App\Core\Console\Commands;

use App\Core\Services\UserManagementService;
use Illuminate\Console\Command;

class UserCreateCommand extends Command
{
    protected $signature = 'user:create {email? : Email address} {--name= : Display name} {--password= : Password} {--admin : Grant administrator privileges}';

    protected $description = 'Create a new user account (first user is always admin)';

    public function handle(UserManagementService $users): int
    {
        $email = (string) ($this->argument('email') ?: $this->ask('Email address'));
        $email = $users->normalizeEmail($email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please provide a valid email address.');

            return self::FAILURE;
        }

        if ($users->findByEmail($email)) {
            $this->error("User [{$email}] already exists.");

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Display name', explode('@', $email)[0]));
        $password = (string) ($this->option('password') ?: $this->secret('Password (min 8 chars)'));

        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = $users->createUser(
            name: $name,
            email: $email,
            password: $password,
            isAdmin: (bool) $this->option('admin'),
            markEmailVerified: true,
        );

        $role = $user->is_admin ? 'Admin' : 'User';
        $this->info("Created {$role} account: {$user->email} (ID: {$user->id})");

        return self::SUCCESS;
    }
}
