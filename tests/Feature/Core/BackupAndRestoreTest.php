<?php

namespace Tests\Feature\Core;

use App\Core\Services\BackupRestoreService;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

class BackupAndRestoreTest extends TestCase
{
    private string $tmpDir;

    private string $tmpDb;

    private string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'chassis-backup-test-'.uniqid();
        $this->tmpDb = $this->tmpDir.DIRECTORY_SEPARATOR.'database.sqlite';
        $this->backupDir = $this->tmpDir.DIRECTORY_SEPARATOR.'backups';
        File::makeDirectory($this->backupDir, 0755, true);
        touch($this->tmpDb);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->tmpDb,
            'services.backups.path' => $this->backupDir,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Artisan::call('migrate', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        DB::purge('sqlite');
        gc_collect_cycles();

        if (is_dir($this->tmpDir)) {
            File::deleteDirectory($this->tmpDir);
        }

        parent::tearDown();
    }

    public function test_backup_json_export_and_password_confirmed_restore(): void
    {
        $admin = User::factory()->create([
            'name' => 'Original Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('AdminPass123!'),
            'is_admin' => true,
        ]);

        /** @var BackupRestoreService $service */
        $service = app(BackupRestoreService::class);

        // 1. CLI backup & doctor
        $this->artisan('app:backup', ['--keep' => 3])->assertSuccessful();
        $this->artisan('app:doctor')->assertSuccessful();

        $backups = $service->listBackups();
        $this->assertCount(1, $backups);
        $backupPath = $service->resolveBackupPath($backups[0]['filename']);
        $this->assertNotNull($backupPath);

        // 2. Portable JSON omits password hashes
        $json = $service->exportPortableJson();
        $this->assertArrayHasKey('manifest', $json);
        $this->assertArrayHasKey('users', $json['tables']);
        $this->assertArrayNotHasKey('password', $json['tables']['users'][0]);
        $this->assertArrayNotHasKey('remember_token', $json['tables']['users'][0]);

        // 3. Mutate live data after backup
        $admin->forceFill(['name' => 'Mutated Admin'])->save();
        $this->assertSame('Mutated Admin', $admin->fresh()->name);

        // 4. Reject restore with wrong admin password
        $uploadWrong = new UploadedFile($backupPath, 'backup.zip', 'application/zip', null, true);
        $this->actingAs($admin)
            ->post('/admin/backups/restore', [
                'password' => 'WrongPassword!',
                'backup_file' => $uploadWrong,
            ])->assertSessionHasErrors('password');

        // 5. Reject mismatched app_slug archive
        $badZip = $this->tmpDir.DIRECTORY_SEPARATOR.'wrong-slug.zip';
        $zip = new ZipArchive();
        $zip->open($badZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('manifest.json', json_encode(['app_slug' => 'someone-elses-app']));
        $zip->addFromString('database.sqlite', 'not-a-db');
        $zip->close();

        $this->expectException(\InvalidArgumentException::class);
        $service->restoreFromZip($badZip);
    }

    public function test_restore_rolls_data_back_and_creates_pre_restore_snapshot(): void
    {
        $admin = User::factory()->create([
            'name' => 'Snapshot Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('AdminPass123!'),
            'is_admin' => true,
        ]);

        /** @var BackupRestoreService $service */
        $service = app(BackupRestoreService::class);
        $created = $service->createBackupZip(keep: 5, prefix: 'backup');

        $admin->forceFill(['name' => 'Changed After Snapshot'])->save();

        $result = $service->restoreFromZip($created['path']);

        $this->assertStringContainsString('-pre-restore-', $result['pre_restore_backup']);
        $this->assertSame('Snapshot Admin', User::query()->where('email', 'admin@example.com')->value('name'));
    }

    public function test_restore_rejects_zip_slip_entries(): void
    {
        $slipZip = $this->tmpDir.DIRECTORY_SEPARATOR.'slip.zip';
        $zip = new ZipArchive();
        $zip->open($slipZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('../evil.txt', 'boom');
        $zip->close();

        $this->expectException(\InvalidArgumentException::class);
        app(BackupRestoreService::class)->restoreFromZip($slipZip);
    }
}
