<?php

namespace App\Core\Console\Commands;

use App\Core\Services\BackupRestoreService;
use Illuminate\Console\Command;

class AppExportJsonCommand extends Command
{
    protected $signature = 'app:export-json {--output= : Write JSON export to a file path instead of stdout}';

    protected $description = 'Export all non-ephemeral application tables as portable JSON';

    public function handle(BackupRestoreService $service): int
    {
        $json = json_encode($service->exportPortableJson(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $this->error('Failed to encode JSON export.');

            return self::FAILURE;
        }

        $output = $this->option('output');
        if (is_string($output) && trim($output) !== '') {
            file_put_contents($output, $json);
            $this->info("JSON export written to {$output}");

            return self::SUCCESS;
        }

        $this->line($json);

        return self::SUCCESS;
    }
}
