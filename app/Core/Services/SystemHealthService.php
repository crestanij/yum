<?php

namespace App\Core\Services;

use Carbon\Carbon;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemHealthService
{
    /**
     * @return array<string, mixed>
     */
    public function diagnostics(): array
    {
        $checks = [];
        $connection = DB::connection();
        $isSqlite = $connection instanceof SQLiteConnection;
        $dbPath = $isSqlite ? (string) $connection->getDatabaseName() : '';
        $isFileSqlite = $isSqlite && $dbPath !== ':memory:' && file_exists($dbPath);

        if ($isFileSqlite) {
            $journalMode = strtolower((string) ($connection->selectOne('PRAGMA journal_mode')->journal_mode ?? 'unknown'));
            $foreignKeys = (int) ($connection->selectOne('PRAGMA foreign_keys')->foreign_keys ?? 0);
            $integrity = (string) ($connection->selectOne('PRAGMA integrity_check')->integrity_check ?? 'error');

            $checks[] = [
                'name' => 'SQLite WAL Mode',
                'ok' => $journalMode === 'wal',
                'detail' => strtoupper($journalMode),
            ];
            $checks[] = [
                'name' => 'SQLite Foreign Keys',
                'ok' => $foreignKeys === 1,
                'detail' => $foreignKeys === 1 ? 'Enabled' : 'Disabled',
            ];
            $checks[] = [
                'name' => 'SQLite Integrity Check',
                'ok' => strtolower($integrity) === 'ok',
                'detail' => $integrity,
            ];
        } else {
            $checks[] = [
                'name' => 'Database Connection',
                'ok' => true,
                'detail' => $isSqlite ? 'SQLite (:memory:)' : config('database.default'),
            ];
        }

        $appKeySet = trim((string) config('app.key')) !== '';
        $checks[] = [
            'name' => 'Application Key (APP_KEY)',
            'ok' => $appKeySet,
            'detail' => $appKeySet ? 'Configured' : 'Missing',
        ];

        $storageWritable = is_writable(storage_path('app'));
        $checks[] = [
            'name' => 'Storage Directory Writable',
            'ok' => $storageWritable,
            'detail' => storage_path('app'),
        ];

        $backupDir = app(BackupRestoreService::class)->backupDirectory();
        $backupWritable = is_dir($backupDir) ? is_writable($backupDir) : is_writable(dirname($backupDir));
        $checks[] = [
            'name' => 'Backup Directory Writable',
            'ok' => $backupWritable,
            'detail' => $backupDir,
        ];

        $cfEnabled = (bool) config('services.cloudflare_access.enabled');
        $cfConfigured = trim((string) config('services.cloudflare_access.team_domain')) !== ''
            && trim((string) config('services.cloudflare_access.aud')) !== '';
        $checks[] = [
            'name' => 'Cloudflare Access SSO',
            'ok' => ! $cfEnabled || $cfConfigured,
            'detail' => $cfEnabled ? ($cfConfigured ? 'Enabled & Configured' : 'Enabled (Missing Domain/AUD)') : 'Disabled',
        ];

        $diskBase = is_dir('/data') ? '/data' : storage_path();
        $diskFreeBytes = @disk_free_space($diskBase);
        $diskTotalBytes = @disk_total_space($diskBase);

        return [
            'all_ok' => collect($checks)->every(fn (array $c) => $c['ok']),
            'checks' => $checks,
            'storage' => [
                'db_path' => $dbPath ?: ':memory:',
                'db_size_bytes' => $isFileSqlite ? (int) @filesize($dbPath) : 0,
                'wal_size_bytes' => ($isFileSqlite && file_exists($dbPath.'-wal')) ? (int) @filesize($dbPath.'-wal') : 0,
                'uploads_size_bytes' => $this->directorySize(storage_path('app')),
                'backup_dir' => $backupDir,
                'disk_free_bytes' => $diskFreeBytes !== false ? (int) $diskFreeBytes : null,
                'disk_total_bytes' => $diskTotalBytes !== false ? (int) $diskTotalBytes : null,
            ],
            'workers' => [
                'queue_enabled' => (bool) config('app_manifest.workers.queue', false),
                'scheduler_enabled' => (bool) config('app_manifest.workers.scheduler', false),
                'pending_jobs' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0,
                'failed_jobs_count' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function failedJobs(int $limit = 50): array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return [];
        }

        return DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->limit($limit)
            ->get()
            ->map(function (object $row): array {
                $payload = json_decode((string) $row->payload, true);
                $displayName = is_array($payload) ? (string) ($payload['displayName'] ?? 'Job') : 'Job';
                $exceptionFirstLine = strtok((string) $row->exception, "\n") ?: 'Failed';

                $failedAt = (string) $row->failed_at;
                try {
                    $failedAt = Carbon::parse($failedAt, (string) config('app.timezone', 'UTC'))->utc()->toIso8601String();
                } catch (\Throwable) {
                    // Keep raw value if parsing fails
                }

                return [
                    'id' => $row->id,
                    'uuid' => $row->uuid,
                    'queue' => $row->queue,
                    'job' => $displayName,
                    'error' => mb_substr($exceptionFirstLine, 0, 240),
                    'failed_at' => $failedAt,
                ];
            })
            ->all();
    }

    public function directorySize(string $path): int
    {
        if (! is_dir($path)) {
            return 0;
        }

        $total = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $total += $file->getSize();
            }
        }

        return $total;
    }
}
