<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UserListCommand extends Command
{
    protected $signature = 'user:list';

    protected $description = 'List all Yum user accounts';

    public function handle(): int
    {
        $users = User::query()
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'is_admin', 'created_at']);

        if ($users->isEmpty()) {
            $this->info('No users found. Register the first admin account via the web UI or `php artisan user:create`.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Email', 'Admin', 'Created At'],
            $users->map(fn (User $u) => [
                $u->id,
                $u->name,
                $u->email,
                $u->is_admin ? 'Yes' : 'No',
                $u->created_at?->toDateTimeString() ?? '-',
            ])->all()
        );

        return self::SUCCESS;
    }
}
