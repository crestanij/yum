<?php

namespace App\Core\Console\Commands;

use App\Core\Services\BackupRestoreService;
use Illuminate\Console\Command;

class AppRestoreCommand extends Command
{
    protected $signature = 'app:restore {path : Path to the backup ZIP archive} {--force : Skip interactive confirmation}';

    protected $description = 'Verify and restore a SQLite + storage ZIP backup archive';

    public function handle(BackupRestoreService $service): int
    {
        $path = (string) $this->argument('path');

        if (! $this->option('force') && ! $this->confirm("Restore backup from [{$path}]? A pre-restore snapshot will be saved first.")) {
            $this->line('Cancelled.');

            return self::SUCCESS;
        }

        try {
            $result = $service->restoreFromZip($path);
        } catch (\Throwable $e) {
            $this->error('Restore failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Restore completed. Pre-restore safety snapshot saved as: {$result['pre_restore_backup']}");

        return self::SUCCESS;
    }
}
