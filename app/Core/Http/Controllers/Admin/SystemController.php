<?php

namespace App\Core\Http\Controllers\Admin;

use App\Core\Services\SystemHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class SystemController extends Controller
{
    public function index(SystemHealthService $health): Response
    {
        return Inertia::render('core/admin/System', [
            'diagnostics' => $health->diagnostics(),
            'failedJobs' => $health->failedJobs(),
        ]);
    }

    public function retryJob(string $id): RedirectResponse
    {
        if (! Schema::hasTable('failed_jobs')) {
            return back()->with('error', 'Failed jobs table is not available.');
        }

        Artisan::call('queue:retry', ['id' => [$id]]);

        return back()->with('success', "Queued retry for failed job #{$id}.");
    }

    public function retryAllJobs(): RedirectResponse
    {
        if (! Schema::hasTable('failed_jobs')) {
            return back()->with('error', 'Failed jobs table is not available.');
        }

        Artisan::call('queue:retry', ['id' => ['all']]);

        return back()->with('success', 'Queued retry for all failed jobs.');
    }

    public function flushJobs(): RedirectResponse
    {
        if (Schema::hasTable('failed_jobs')) {
            DB::table('failed_jobs')->truncate();
        }

        return back()->with('success', 'Cleared all failed jobs.');
    }
}
