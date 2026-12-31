<?php

namespace App\Core\Console\Commands;

use App\Core\Services\UserManagementService;
use DomainException;
use Illuminate\Console\Command;

class UserDeleteCommand extends Command
{
    protected $signature = 'user:delete {email : User email address} {--force : Skip confirmation}';

    protected $description = 'Delete a user account safely (protects the last admin)';

    public function handle(UserManagementService $users): int
    {
        $user = $users->findByEmail((string) $this->argument('email'));
        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Delete user [{$user->email}]?")) {
            $this->line('Cancelled.');

            return self::SUCCESS;
        }

        try {
            $users->deleteUser($user);
        } catch (DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Deleted user {$user->email}.");

        return self::SUCCESS;
    }
}
