<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class UserAdminCommand extends Command
{
    protected $signature = 'user:admin
        {email : Email address of the user}
        {--revoke : Revoke admin privileges instead of granting}';

    protected $description = 'Promote or demote a user administrator role';

    public function handle(UserManagementService $service): int
    {
        $email = $service->normalizeEmail((string) $this->argument('email'));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("User [{$email}] not found.");

            return self::FAILURE;
        }

        $grant = ! (bool) $this->option('revoke');

        try {
            $service->setAdmin($user, $grant);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($grant
            ? "Granted admin privileges to [{$user->email}]."
            : "Revoked admin privileges from [{$user->email}].");

        return self::SUCCESS;
    }
}
