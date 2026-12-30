<?php

namespace App\Services;

use App\Models\LoginAttempt;
use Illuminate\Http\Request;

class LoginAttemptService
{
    public function resolveClientIp(Request $request): string
    {
        $cfIp = $request->header('CF-Connecting-IP');
        if (is_string($cfIp) && trim($cfIp) !== '') {
            return trim($cfIp);
        }

        return (string) ($request->ip() ?? '127.0.0.1');
    }

    public function record(
        Request $request,
        string $email,
        string $status,
        string $authMethod = 'password',
        ?string $failureReason = null,
        ?int $userId = null,
    ): LoginAttempt {
        return LoginAttempt::query()->create([
            'user_id' => $userId,
            'email' => mb_strtolower(trim($email)),
            'status' => $status,
            'auth_method' => $authMethod,
            'failure_reason' => $failureReason,
            'ip_address' => $this->resolveClientIp($request),
            'user_agent' => mb_substr((string) ($request->userAgent() ?? ''), 0, 500),
            'created_at' => now(),
        ]);
    }
}
