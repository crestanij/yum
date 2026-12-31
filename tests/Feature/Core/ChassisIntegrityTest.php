<?php

namespace Tests\Feature\Core;

use App\Core\ChassisVersion;
use Tests\TestCase;

class ChassisIntegrityTest extends TestCase
{
    public function test_app_version_matches_root_version_file(): void
    {
        $versionPath = base_path('VERSION');
        $this->assertFileExists($versionPath);

        $fileVersion = trim((string) file_get_contents($versionPath));
        $this->assertNotEmpty($fileVersion);
        $this->assertSame($fileVersion, config('app.version'));
    }

    public function test_chassis_manifest_checksums_match_core_files(): void
    {
        $manifestPath = base_path('.chassis-manifest.json');
        $this->assertFileExists($manifestPath, 'Missing .chassis-manifest.json — run apply-chassis.ps1');

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame(ChassisVersion::VERSION, $manifest['chassis_version'] ?? null);
        $this->assertNotEmpty($manifest['files'] ?? []);

        foreach ($manifest['files'] as $relativePath => $expectedHash) {
            $fullPath = base_path($relativePath);
            $this->assertFileExists($fullPath, "Core chassis file missing: {$relativePath}");

            $raw = (string) file_get_contents($fullPath);
            $normalized = str_replace("\r\n", "\n", $raw);
            $actualHash = hash('sha256', $normalized);

            $this->assertSame(
                $expectedHash,
                $actualHash,
                "Core chassis file [{$relativePath}] was modified outside the chassis skill."
            );
        }
    }
}
