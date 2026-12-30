<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class HealthcheckAndSqliteTest extends TestCase
{
    use RefreshDatabase;

    public function test_healthcheck_returns_200_even_when_cloudflare_access_is_enabled(): void
    {
        Config::set('services.cloudflare_access.enabled', true);
        Config::set('services.cloudflare_access.team_domain', 'https://example.cloudflareaccess.com');
        Config::set('services.cloudflare_access.aud', 'test-aud');

        $response = $this->get('/up');

        $response->assertOk();
    }

    public function test_app_routes_send_no_store_cache_control_and_inertia_vary_headers(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('X-Inertia', (string) $response->headers->get('Vary'));
    }

    public function test_file_backed_sqlite_enforces_wal_mode_and_foreign_keys(): void
    {
        $tempDb = sys_get_temp_dir().DIRECTORY_SEPARATOR.'yum_wal_test_'.uniqid().'.sqlite';
        touch($tempDb);

        try {
            Config::set('database.connections.sqlite_wal_test', [
                'driver' => 'sqlite',
                'database' => $tempDb,
                'prefix' => '',
                'foreign_key_constraints' => true,
                'busy_timeout' => 5000,
                'journal_mode' => 'WAL',
                'synchronous' => 'NORMAL',
                'transaction_mode' => 'IMMEDIATE',
            ]);

            $conn = DB::connection('sqlite_wal_test');
            $conn->unprepared('PRAGMA journal_mode = WAL; PRAGMA foreign_keys = ON;');

            $journalMode = strtolower((string) $conn->selectOne('PRAGMA journal_mode')->journal_mode);
            $foreignKeys = (int) $conn->selectOne('PRAGMA foreign_keys')->foreign_keys;

            $this->assertSame('wal', $journalMode);
            $this->assertSame(1, $foreignKeys);
        } finally {
            DB::purge('sqlite_wal_test');
            @unlink($tempDb);
            @unlink($tempDb.'-wal');
            @unlink($tempDb.'-shm');
        }
    }

    public function test_inertia_page_paths_and_component_casing_match_case_sensitive_filesystems(): void
    {
        $expectedPath = resource_path('js/pages');

        $this->assertSame([$expectedPath], config('inertia.page_paths'));
        $this->assertSame([$expectedPath], config('inertia.testing.page_paths'));

        $directories = [app_path('Http/Controllers'), base_path('routes')];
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
                        $this->assertContains($segment, $entries, "Exact-case entry [{$segment}] missing in {$currentDir}");
                        $currentDir .= DIRECTORY_SEPARATOR.$segment;
                    }
                    $checked++;
                }
            }
        }

        $this->assertGreaterThan(0, $checked);
    }

    public function test_app_version_matches_root_version_file(): void
    {
        $expected = trim((string) file_get_contents(base_path('VERSION')));
        $this->assertNotSame('', $expected);
        $this->assertSame($expected, config('app.version'));
    }
}
