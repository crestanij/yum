<?php

namespace App\Core\Services;

use App\Core\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\Request;

class LoginAttemptService
{
    public function resolveClientIp(Request $request): string
    {
        $cfIp = trim((string) $request->header('CF-Connecting-IP', ''));

        return $cfIp !== '' ? $cfIp : (string) $request->ip();
    }

    public function record(
        Request $request,
        string $email,
        string $status,
        string $authMethod = 'password',
        ?string $failureReason = null,
        ?User $user = null,
    ): LoginAttempt {
        return LoginAttempt::query()->create([
            'user_id' => $user?->id,
            'email' => mb_strtolower(trim($email)),
            'status' => $status,
            'auth_method' => $authMethod,
            'failure_reason' => $failureReason,
            'ip_address' => $this->resolveClientIp($request),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
