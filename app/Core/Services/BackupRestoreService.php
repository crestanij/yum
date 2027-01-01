<?php

namespace App\Core\Services;

use App\Core\ChassisVersion;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class BackupRestoreService
{
    private const MAX_UNCOMPRESSED_BYTES = 268435456; // 256 MB

    private const EPHEMERAL_TABLES = [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    public function backupDirectory(): string
    {
        $configured = config('services.backups.path');
        if (is_string($configured) && trim($configured) !== '') {
            return rtrim($configured, '/\\');
        }

        if (is_dir('/data') && is_writable('/data')) {
            return '/data/backups';
        }

        return storage_path('backups');
    }

    public function appSlug(): string
    {
        return (string) config('app_manifest.slug', Str::slug((string) config('app.name', 'app')));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBackups(): array
    {
        $dir = $this->backupDirectory();
        if (! is_dir($dir)) {
            return [];
        }

        $items = [];
        foreach (File::files($dir) as $file) {
            if (strtolower($file->getExtension()) !== 'zip') {
                continue;
            }

            $items[] = [
                'filename' => $file->getFilename(),
                'size_bytes' => $file->getSize(),
                'created_at' => gmdate('Y-m-d\TH:i:s\Z', $file->getMTime()),
                'kind' => str_contains($file->getFilename(), '-pre-restore-') ? 'pre-restore' : 'snapshot',
            ];
        }

        usort($items, fn (array $a, array $b) => strcmp($b['created_at'], $a['created_at']));

        return $items;
    }

    public function resolveBackupPath(string $filename): ?string
    {
        $clean = basename($filename);
        if ($clean !== $filename || ! str_ends_with(strtolower($clean), '.zip')) {
            return null;
        }

        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.$clean;

        return is_file($path) ? $path : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildManifest(): array
    {
        return [
            'format_version' => 1,
            'app_slug' => $this->appSlug(),
            'app_name' => (string) config('app.name', 'App'),
            'app_version' => (string) config('app.version', '0.1.0'),
            'chassis_version' => ChassisVersion::VERSION,
            'created_at' => now()->toIso8601String(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'table_counts' => $this->tableCounts(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function tableCounts(): array
    {
        $counts = [];
        foreach ($this->sqliteUserTables() as $table) {
            try {
                $counts[$table] = DB::table($table)->count();
            } catch (\Throwable) {
                $counts[$table] = 0;
            }
        }

        return $counts;
    }

    /**
     * @return array{path: string, filename: string, size_bytes: int, created_at: string, manifest: array<string, mixed>}
     */
    public function createBackupZip(?int $keep = 7, string $prefix = 'backup'): array
    {
        $connection = DB::connection();
        if (! $connection instanceof SQLiteConnection) {
            throw new RuntimeException('Automated ZIP backups currently support SQLite databases only.');
        }

        $dbPath = (string) $connection->getDatabaseName();
        if ($dbPath === ':memory:') {
            throw new RuntimeException('Cannot create a file backup from an in-memory SQLite database.');
        }

        $backupDir = $this->backupDirectory();
        if (! is_dir($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $safePrefix = preg_replace('/[^a-z0-9\-]/i', '', $prefix) ?: 'backup';
        $timestamp = now()->format('Ymd-His');
        $filename = "{$this->appSlug()}-{$safePrefix}-{$timestamp}.zip";
        $zipPath = $backupDir.DIRECTORY_SEPARATOR.$filename;

        // Avoid filename collision when two backups happen within the same second
        $suffix = 1;
        while (file_exists($zipPath)) {
            $filename = "{$this->appSlug()}-{$safePrefix}-{$timestamp}-{$suffix}.zip";
            $zipPath = $backupDir.DIRECTORY_SEPARATOR.$filename;
            $suffix++;
        }

        // VACUUM INTO requires a destination file that does NOT already exist
        $tmpSqlite = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fleet-snapshot-'.Str::uuid().'.sqlite';
        $escapedTmp = str_replace("'", "''", str_replace('\\', '/', $tmpSqlite));

        try {
            $connection->unprepared("VACUUM INTO '{$escapedTmp}'");

            $manifest = $this->buildManifest();

            $zip = new ZipArchive();
            $opened = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($opened !== true) {
                throw new RuntimeException("Unable to create backup archive at {$zipPath} (error {$opened}).");
            }

            $zip->addFile($tmpSqlite, 'database.sqlite');
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

            $storageApp = storage_path('app');
            if (is_dir($storageApp)) {
                $this->addDirectoryToZip($zip, $storageApp, 'storage');
            }

            $zip->close();
        } finally {
            if (file_exists($tmpSqlite)) {
                @unlink($tmpSqlite);
            }
        }

        if ($keep !== null && $keep > 0) {
            $this->pruneBackups($safePrefix, $keep);
        }

        return [
            'path' => $zipPath,
            'filename' => $filename,
            'size_bytes' => (int) filesize($zipPath),
            'created_at' => now()->toIso8601String(),
            'manifest' => $manifest,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function exportPortableJson(): array
    {
        $tables = [];
        foreach ($this->sqliteUserTables() as $table) {
            if (in_array($table, self::EPHEMERAL_TABLES, true)) {
                continue;
            }

            $rows = DB::table($table)->get()->map(function (object $row) use ($table): array {
                $arr = (array) $row;
                if ($table === 'users') {
                    unset($arr['password'], $arr['remember_token']);
                }

                return $arr;
            })->all();

            $tables[$table] = $rows;
        }

        return [
            'manifest' => $this->buildManifest(),
            'tables' => $tables,
        ];
    }

    /**
     * @return array{restored_from: array<string, mixed>, pre_restore_backup: string, table_counts: array<string, int>}
     */
    public function restoreFromZip(string $zipFilePath): array
    {
        $connection = DB::connection();
        if (! $connection instanceof SQLiteConnection) {
            throw new RuntimeException('Backup restore currently supports SQLite databases only.');
        }

        $liveDbPath = (string) $connection->getDatabaseName();
        if ($liveDbPath === ':memory:') {
            throw new RuntimeException('Cannot restore a ZIP backup onto an in-memory SQLite database.');
        }

        if (! is_file($zipFilePath)) {
            throw new InvalidArgumentException('Backup archive file could not be found.');
        }

        $extractDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fleet-restore-'.Str::uuid();
        File::makeDirectory($extractDir, 0700, true);

        try {
            $zip = new ZipArchive();
            if ($zip->open($zipFilePath) !== true) {
                throw new InvalidArgumentException('Uploaded file is not a valid ZIP archive.');
            }

            $totalBytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $entryName = (string) $stat['name'];
                $this->assertSafeZipEntry($entryName);

                $totalBytes += (int) ($stat['size'] ?? 0);
                if ($totalBytes > self::MAX_UNCOMPRESSED_BYTES) {
                    $zip->close();
                    throw new InvalidArgumentException('Backup archive exceeds the maximum allowed uncompressed size.');
                }
            }

            if (! $zip->extractTo($extractDir)) {
                $zip->close();
                throw new RuntimeException('Failed to extract backup archive.');
            }
            $zip->close();

            $manifestPath = $extractDir.DIRECTORY_SEPARATOR.'manifest.json';
            $sqlitePath = $extractDir.DIRECTORY_SEPARATOR.'database.sqlite';

            if (! is_file($manifestPath) || ! is_file($sqlitePath)) {
                throw new InvalidArgumentException('Backup archive is missing manifest.json or database.sqlite.');
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            if (! is_array($manifest)) {
                throw new InvalidArgumentException('Backup manifest.json is malformed.');
            }

            $backupSlug = (string) ($manifest['app_slug'] ?? '');
            if ($backupSlug !== $this->appSlug()) {
                throw new InvalidArgumentException(
                    "Backup belongs to '{$backupSlug}', cannot restore into '{$this->appSlug()}'."
                );
            }

            $this->verifyCandidateSqlite($sqlitePath);

            // Always capture a pre-restore safety snapshot before overwriting live data
            $preRestore = $this->createBackupZip(keep: 10, prefix: 'pre-restore');

            // Disconnect and purge SQLite handles so Windows/Linux release file locks
            DB::disconnect('sqlite');
            DB::purge('sqlite');
            gc_collect_cycles();

            @unlink($liveDbPath.'-wal');
            @unlink($liveDbPath.'-shm');

            if (! @copy($sqlitePath, $liveDbPath)) {
                throw new RuntimeException('Failed to overwrite the live SQLite database file.');
            }

            $extractedStorage = $extractDir.DIRECTORY_SEPARATOR.'storage';
            if (is_dir($extractedStorage)) {
                $this->syncStorageDirectory($extractedStorage, storage_path('app'));
            }

            // Reconnect and ensure schema is migrated up to the current release
            DB::reconnect('sqlite');
            Artisan::call('migrate', ['--force' => true]);

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->delete();
            }

            return [
                'restored_from' => $manifest,
                'pre_restore_backup' => $preRestore['filename'],
                'table_counts' => $this->tableCounts(),
            ];
        } finally {
            if (is_dir($extractDir)) {
                File::deleteDirectory($extractDir);
            }
        }
    }

    private function assertSafeZipEntry(string $entryName): void
    {
        if (
            $entryName === '' ||
            str_contains($entryName, "\0") ||
            str_starts_with($entryName, '/') ||
            str_starts_with($entryName, '\\') ||
            str_contains($entryName, ':') ||
            preg_match('#(^|[\\\\/])\.\.([\\\\/]|$)#', $entryName) === 1
        ) {
            throw new InvalidArgumentException("Unsafe path detected in backup archive: {$entryName}");
        }
    }

    private function verifyCandidateSqlite(string $sqlitePath): void
    {
        $pdo = null;
        try {
            $pdo = new \PDO('sqlite:'.$sqlitePath);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $integrity = (string) ($pdo->query('PRAGMA integrity_check')->fetchColumn() ?: '');
            if (strtolower($integrity) !== 'ok') {
                throw new InvalidArgumentException("SQLite integrity check failed: {$integrity}");
            }

            $hasUsers = (bool) $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
            if (! $hasUsers) {
                throw new InvalidArgumentException('Backup SQLite database does not contain a users table.');
            }

            $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_admin = 1')->fetchColumn();
            if ($adminCount < 1) {
                throw new InvalidArgumentException('Backup SQLite database must contain at least one administrator account.');
            }
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Backup database could not be verified: '.$e->getMessage(), 0, $e);
        } finally {
            $pdo = null;
        }
    }

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $zipPrefix): void
    {
        $baseLen = strlen(rtrim($directory, '/\\')) + 1;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), $baseLen));
            if (str_starts_with($relative, 'backups/') || str_starts_with($relative, 'livewire-tmp/')) {
                continue;
            }

            $zip->addFile($file->getPathname(), $zipPrefix.'/'.$relative);
        }
    }

    private function syncStorageDirectory(string $sourceDir, string $targetDir): void
    {
        if (! is_dir($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }

        foreach (File::allFiles($targetDir, true) as $existing) {
            $relative = str_replace('\\', '/', $existing->getRelativePathname());
            if (str_starts_with($relative, 'backups/') || $relative === '.gitignore') {
                continue;
            }
            @unlink($existing->getPathname());
        }

        File::copyDirectory($sourceDir, $targetDir);
    }

    private function pruneBackups(string $prefix, int $keep): void
    {
        $dir = $this->backupDirectory();
        if (! is_dir($dir)) {
            return;
        }

        $pattern = "{$this->appSlug()}-{$prefix}-";
        $matches = array_values(array_filter(
            File::files($dir),
            fn (\SplFileInfo $f) => str_starts_with($f->getFilename(), $pattern) && strtolower($f->getExtension()) === 'zip'
        ));

        usort($matches, fn (\SplFileInfo $a, \SplFileInfo $b) => $b->getMTime() <=> $a->getMTime());

        foreach (array_slice($matches, $keep) as $stale) {
            @unlink($stale->getPathname());
        }
    }

    /**
     * @return list<string>
     */
    private function sqliteUserTables(): array
    {
        $rows = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

        return array_values(array_map(fn (object $r) => (string) $r->name, $rows));
    }
}
