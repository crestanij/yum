<?php

namespace App\Core\Console\Commands;

use App\Core\Services\UserManagementService;
use DomainException;
use Illuminate\Console\Command;

class UserAdminCommand extends Command
{
    protected $signature = 'user:admin {email : User email address} {--revoke : Revoke administrator privileges}';

    protected $description = 'Promote or demote a user administrator role';

    public function handle(UserManagementService $users): int
    {
        $user = $users->findByEmail((string) $this->argument('email'));
        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $isAdmin = ! (bool) $this->option('revoke');

        try {
            $users->setAdmin($user, $isAdmin);
        } catch (DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($isAdmin ? "Promoted {$user->email} to Admin." : "Revoked Admin privileges from {$user->email}.");

        return self::SUCCESS;
    }
}
