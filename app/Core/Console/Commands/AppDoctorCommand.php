<?php

namespace App\Core\Console\Commands;

use App\Core\Services\SystemHealthService;
use Illuminate\Console\Command;

class AppDoctorCommand extends Command
{
    protected $signature = 'app:doctor';

    protected $description = 'Verify SQLite WAL health, integrity check, storage permissions, and runtime configuration';

    public function handle(SystemHealthService $health): int
    {
        $report = $health->diagnostics();

        $rows = array_map(fn (array $check) => [
            $check['ok'] ? 'OK' : 'FAIL',
            $check['name'],
            $check['detail'],
        ], $report['checks']);

        $this->table(['Status', 'Check', 'Detail'], $rows);

        if (! $report['all_ok']) {
            $this->error('One or more health checks failed.');

            return self::FAILURE;
        }

        $this->info('All platform health checks passed.');

        return self::SUCCESS;
    }
}
