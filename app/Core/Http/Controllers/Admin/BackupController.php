<?php

namespace App\Core\Http\Controllers\Admin;

use App\Core\Contracts\AppDataExporter;
use App\Core\Services\BackupRestoreService;
use App\Core\Services\SystemHealthService;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(BackupRestoreService $backups, SystemHealthService $health): Response
    {
        $exporters = [];
        foreach ($this->configuredExporters() as $exporter) {
            $exporters[] = [
                'key' => $exporter->key(),
                'label' => $exporter->label(),
                'description' => $exporter->description(),
            ];
        }

        $diagnostics = $health->diagnostics();

        return Inertia::render('core/admin/Backups', [
            'backups' => $backups->listBackups(),
            'backupDir' => $backups->backupDirectory(),
            'appSlug' => $backups->appSlug(),
            'storage' => $diagnostics['storage'],
            'exporters' => $exporters,
            'tableCounts' => $backups->tableCounts(),
        ]);
    }

    public function createSnapshot(BackupRestoreService $backups): RedirectResponse
    {
        try {
            $created = $backups->createBackupZip(keep: 7, prefix: 'backup');
        } catch (\Throwable $e) {
            return back()->with('error', 'Backup failed: '.$e->getMessage());
        }

        return back()->with('success', "Backup snapshot created: {$created['filename']}");
    }

    public function downloadZip(string $filename, BackupRestoreService $backups): BinaryFileResponse
    {
        $path = $backups->resolveBackupPath($filename);
        abort_if($path === null, 404, 'Backup file not found.');

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/zip',
        ]);
    }

    public function downloadFreshZip(BackupRestoreService $backups): BinaryFileResponse
    {
        $created = $backups->createBackupZip(keep: 7, prefix: 'backup');

        return response()->download($created['path'], $created['filename'], [
            'Content-Type' => 'application/zip',
        ]);
    }

    public function exportJson(BackupRestoreService $backups): StreamedResponse
    {
        $payload = $backups->exportPortableJson();
        $filename = $backups->appSlug().'-export-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function exportCustom(Request $request, string $exporterKey): StreamedResponse
    {
        foreach ($this->configuredExporters() as $exporter) {
            if ($exporter->key() === $exporterKey) {
                return $exporter->download($request->user());
            }
        }

        abort(404, 'Data exporter not found.');
    }

    public function restore(Request $request, BackupRestoreService $backups): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'backup_file' => ['required', 'file', 'mimes:zip', 'max:102400'],
        ]);

        $actingUser = $request->user();
        if (! $actingUser || ! Hash::check((string) $request->input('password'), (string) $actingUser->password)) {
            throw ValidationException::withMessages([
                'password' => 'Administrator password is incorrect.',
            ]);
        }

        $actingEmail = (string) $actingUser->email;

        try {
            $result = $backups->restoreFromZip($request->file('backup_file')->getRealPath());
        } catch (\Throwable $e) {
            return back()->with('error', 'Restore failed: '.$e->getMessage());
        }

        // Re-authenticate if the admin account still exists in the restored database
        $restoredAdmin = User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($actingEmail)])
            ->where('is_admin', true)
            ->first();

        if ($restoredAdmin) {
            Auth::login($restoredAdmin, remember: true);
            $request->session()->regenerate();

            return redirect()->route('admin.backups.index')
                ->with('success', "Backup restored successfully. Safety copy saved as {$result['pre_restore_backup']}.");
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', "Backup restored successfully. Please sign in with an administrator account from the restored database.");
    }

    /**
     * @return list<AppDataExporter>
     */
    private function configuredExporters(): array
    {
        $classes = config('app_manifest.exporters', []);
        if (! is_array($classes)) {
            return [];
        }

        $instances = [];
        foreach ($classes as $class) {
            if (is_string($class) && class_exists($class)) {
                $instance = app($class);
                if ($instance instanceof AppDataExporter) {
                    $instances[] = $instance;
                }
            }
        }

        return $instances;
    }
}
