<?php

namespace App\Core\Console\Commands;

use App\Core\Services\BackupRestoreService;
use Illuminate\Console\Command;

class AppBackupCommand extends Command
{
    protected $signature = 'app:backup {--keep=7 : Number of snapshot archives to retain}';

    protected $description = 'Create an atomic SQLite WAL + storage ZIP backup snapshot';

    public function handle(BackupRestoreService $service): int
    {
        $keep = max(1, (int) $this->option('keep'));

        try {
            $backup = $service->createBackupZip(keep: $keep, prefix: 'backup');
        } catch (\Throwable $e) {
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $sizeMb = number_format($backup['size_bytes'] / 1048576, 2);
        $this->info("Backup created: {$backup['path']} ({$sizeMb} MB)");

        return self::SUCCESS;
    }
}
