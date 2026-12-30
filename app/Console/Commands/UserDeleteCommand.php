<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class UserDeleteCommand extends Command
{
    protected $signature = 'user:delete
        {email : Email address of the user}
        {--force : Skip confirmation prompt}';

    protected $description = 'Delete a Yum user account';

    public function handle(UserManagementService $service): int
    {
        $email = $service->normalizeEmail((string) $this->argument('email'));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("User [{$email}] not found.");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Delete user [{$user->email}]? Their shared recipes will remain in the cookbook.")) {
            $this->info('Cancelled.');

            return self::SUCCESS;
        }

        try {
            $service->deleteUser($user);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Deleted user [{$email}].");

        return self::SUCCESS;
    }
}
