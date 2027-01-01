<?php

namespace App\Core\Http\Controllers\Admin;

use App\Core\ChassisVersion;
use App\Core\Services\BackupRestoreService;
use App\Core\Services\UserManagementService;
use App\Core\Support\Timezone;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    public function index(BackupRestoreService $backups, UserManagementService $users): Response
    {
        $sqliteVersion = '';
        try {
            $sqliteVersion = (string) (DB::selectOne('select sqlite_version() as v')->v ?? '');
        } catch (\Throwable) {
            $sqliteVersion = 'N/A';
        }

        return Inertia::render('core/admin/About', [
            'about' => [
                'app_name' => (string) config('app.name', 'App'),
                'app_slug' => $backups->appSlug(),
                'app_version' => (string) config('app.version', '0.1.0'),
                'chassis_version' => ChassisVersion::VERSION,
                'build_sha' => (string) config('app.build_sha', ''),
                'build_date' => (string) config('app.build_date', ''),
                'environment' => (string) config('app.env', 'production'),
                'admin_timezone' => Timezone::admin(),
                'registration_mode' => $users->registrationMode(),
                'cf_access_enabled' => (bool) config('services.cloudflare_access.enabled'),
                'healthcheck_path' => '/up',
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'sqlite_version' => $sqliteVersion,
                'table_counts' => $backups->tableCounts(),
            ],
        ]);
    }
}
