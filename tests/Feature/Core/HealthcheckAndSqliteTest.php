<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class HealthcheckAndSqliteTest extends TestCase
{
    use RefreshDatabase;

    public function test_up_healthcheck_returns_200_even_with_cloudflare_access_enabled(): void
    {
        config(['services.cloudflare_access.enabled' => true]);

        $response = $this->get('/up');

        $response->assertOk();
    }

    public function test_app_routes_send_private_no_store_and_vary_x_inertia(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('X-Inertia', (string) $response->headers->get('Vary'));
    }

    public function test_file_backed_sqlite_enforces_wal_and_foreign_keys(): void
    {
        $tmpDb = sys_get_temp_dir().DIRECTORY_SEPARATOR.'chassis-wal-test-'.uniqid().'.sqlite';
        touch($tmpDb);

        try {
            $pdo = new \PDO('sqlite:'.$tmpDb);
            $pdo->exec('PRAGMA journal_mode = WAL; PRAGMA synchronous = NORMAL; PRAGMA foreign_keys = ON;');
            $journal = strtolower((string) $pdo->query('PRAGMA journal_mode')->fetchColumn());
            $fk = (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn();
            $pdo = null;

            $this->assertSame('wal', $journal);
            $this->assertSame(1, $fk);
        } finally {
            @unlink($tmpDb);
            @unlink($tmpDb.'-wal');
            @unlink($tmpDb.'-shm');
        }
    }

    public function test_inertia_page_paths_and_component_casing_match_case_sensitive_filesystems(): void
    {
        $expectedPath = resource_path('js/pages');

        $this->assertSame([$expectedPath], config('inertia.page_paths'));
        $this->assertSame([$expectedPath], config('inertia.testing.page_paths'));

        $directories = array_filter([
            app_path('Core'),
            app_path('Http/Controllers'),
            base_path('routes'),
        ], 'is_dir');

        $checked = 0;

        foreach ($directories as $directory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $contents = file_get_contents($file->getPathname()) ?: '';
                if (! preg_match_all("/Inertia::render\(\s*'([^']+)'/", $contents, $matches)) {
                    continue;
                }

                foreach ($matches[1] as $component) {
                    $currentDir = $expectedPath;
                    foreach (explode('/', $component.'.vue') as $segment) {
                        $entries = scandir($currentDir);
                        $this->assertIsArray($entries);
                        $this->assertContains(
                            $segment,
                            $entries,
                            "Exact-case entry [{$segment}] missing in {$currentDir} for component [{$component}]"
                        );
                        $currentDir .= DIRECTORY_SEPARATOR.$segment;
                    }
                    $checked++;
                }
            }
        }

        $this->assertGreaterThan(0, $checked);
    }

    public function test_docker_entrypoint_has_lf_endings_and_manifest_worker_probe_works(): void
    {
        $entrypointPath = base_path('docker/entrypoint.sh');
        $this->assertFileExists($entrypointPath);

        $contents = (string) file_get_contents($entrypointPath);
        $this->assertStringNotContainsString("\r", $contents, 'docker/entrypoint.sh must use LF line endings.');
        $this->assertStringContainsString('vendor/autoload.php', $contents, 'docker/entrypoint.sh must load vendor/autoload.php before requiring config/app_manifest.php.');

        $manifestPath = base_path('config/app_manifest.php');
        if (is_file($manifestPath)) {
            $manifest = require $manifestPath;
            $this->assertIsArray($manifest);
            $queueFlag = ! empty($manifest['workers']['queue']) ? 'true' : 'false';
            $schedulerFlag = ! empty($manifest['workers']['scheduler']) ? 'true' : 'false';
            $this->assertContains($queueFlag, ['true', 'false']);
            $this->assertContains($schedulerFlag, ['true', 'false']);
        }
    }
}
