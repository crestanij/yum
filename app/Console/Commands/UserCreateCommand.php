<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Console\Command;

class UserCreateCommand extends Command
{
    protected $signature = 'user:create
        {--name= : Display name}
        {--email= : Email address}
        {--password= : Password (min 8 characters)}
        {--admin : Grant administrator privileges}';

    protected $description = 'Create a new Yum user account';

    public function handle(UserManagementService $service): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Name'));
        $email = $service->normalizeEmail((string) ($this->option('email') ?: $this->ask('Email address')));
        $password = (string) ($this->option('password') ?: $this->secret('Password (min 8 chars)'));
        $isAdmin = (bool) $this->option('admin');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please provide a valid name and email address.');

            return self::FAILURE;
        }

        if (mb_strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error("A user with email [{$email}] already exists.");

            return self::FAILURE;
        }

        $user = $service->createUser($name, $email, $password, $isAdmin);
        $role = $user->is_admin ? 'admin' : 'member';
        $this->info("Created {$role} user [{$user->email}] (ID: {$user->id}).");

        return self::SUCCESS;
    }
}
