<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use Inertia\Inertia;
use Inertia\Response;

class AdminLoginLogController extends Controller
{
    public function index(): Response
    {
        $attempts = LoginAttempt::query()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->limit(150)
            ->get()
            ->map(fn (LoginAttempt $a) => [
                'id' => $a->id,
                'email' => $a->email,
                'user_name' => $a->user?->name,
                'status' => $a->status,
                'auth_method' => $a->auth_method,
                'failure_reason' => $a->failure_reason,
                'ip_address' => $a->ip_address,
                'user_agent' => $a->user_agent,
                'created_at' => $a->created_at?->toISOString(),
            ]);

        return Inertia::render('Admin/LoginLogs', [
            'attempts' => $attempts,
        ]);
    }
}
