<?php

namespace App\Core\Providers;

use App\Core\Console\Commands\AppBackupCommand;
use App\Core\Console\Commands\AppDoctorCommand;
use App\Core\Console\Commands\AppExportJsonCommand;
use App\Core\Console\Commands\AppRestoreCommand;
use App\Core\Console\Commands\UserAdminCommand;
use App\Core\Console\Commands\UserCreateCommand;
use App\Core\Console\Commands\UserDeleteCommand;
use App\Core\Console\Commands\UserListCommand;
use App\Core\Console\Commands\UserResetPasswordCommand;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureSqlitePragmas();

        if ($this->app->runningInConsole()) {
            $this->commands([
                UserListCommand::class,
                UserCreateCommand::class,
                UserResetPasswordCommand::class,
                UserAdminCommand::class,
                UserDeleteCommand::class,
                AppBackupCommand::class,
                AppRestoreCommand::class,
                AppExportJsonCommand::class,
                AppDoctorCommand::class,
            ]);
        }
    }

    private function configureSqlitePragmas(): void
    {
        try {
            $connection = DB::connection();
        } catch (\Throwable) {
            return;
        }

        if (! $connection instanceof SQLiteConnection) {
            return;
        }

        $database = $connection->getDatabaseName();

        if ($database !== ':memory:' && is_string($database) && file_exists($database)) {
            $connection->unprepared(<<<'SQL'
                PRAGMA journal_mode = WAL;
                PRAGMA synchronous = NORMAL;
                PRAGMA busy_timeout = 5000;
                PRAGMA foreign_keys = ON;
                PRAGMA temp_store = MEMORY;
            SQL);
        }
    }
}
