<?php

namespace App\Core\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UserListCommand extends Command
{
    protected $signature = 'user:list';

    protected $description = 'List all user accounts and administrator status';

    public function handle(): int
    {
        $users = User::query()->orderByDesc('is_admin')->orderBy('id')->get();

        if ($users->isEmpty()) {
            $this->info('No users found.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Email', 'Role', 'Verified', 'Created'],
            $users->map(fn (User $u) => [
                $u->id,
                $u->name,
                $u->email,
                $u->is_admin ? 'Admin' : 'User',
                $u->email_verified_at?->toDateString() ?? 'No',
                $u->created_at?->toDateTimeString() ?? '-',
            ])->all()
        );

        return self::SUCCESS;
    }
}
