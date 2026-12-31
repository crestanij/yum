<?php

namespace App\Core\Http\Controllers\Admin;

use App\Core\Models\LoginAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

class LoginLogController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $query = LoginAttempt::query()->orderByDesc('created_at')->orderByDesc('id');

        if (in_array($status, ['success', 'failed', 'throttled'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(email) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(ip_address) LIKE ?', [$needle]);
            });
        }

        $since = now()->subDays(30);

        return Inertia::render('core/admin/LoginLogs', [
            'logs' => $query->paginate(50)->withQueryString(),
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'stats' => [
                'total' => LoginAttempt::query()->count(),
                'success_30d' => LoginAttempt::query()->where('status', 'success')->where('created_at', '>=', $since)->count(),
                'failed_30d' => LoginAttempt::query()->whereIn('status', ['failed', 'throttled'])->where('created_at', '>=', $since)->count(),
                'unique_ips_30d' => LoginAttempt::query()->where('created_at', '>=', $since)->distinct('ip_address')->count('ip_address'),
            ],
        ]);
    }

    public function clear(): RedirectResponse
    {
        LoginAttempt::query()->delete();

        return back()->with('success', 'Login audit logs cleared.');
    }
}
