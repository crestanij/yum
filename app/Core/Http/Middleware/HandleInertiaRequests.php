<?php

namespace App\Core\Http\Middleware;

use App\Core\ChassisVersion;
use App\Core\Services\UserManagementService;
use App\Core\Support\Timezone;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $manifest = config('app_manifest', []);

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name', $manifest['name'] ?? 'App'),
                'slug' => $manifest['slug'] ?? 'app',
                'tagline' => $manifest['tagline'] ?? '',
                'accent' => $manifest['accent'] ?? 'emerald',
                'icon' => $manifest['icon'] ?? 'Gauge',
                'version' => config('app.version', '0.1.0'),
                'chassisVersion' => ChassisVersion::VERSION,
                'buildSha' => config('app.build_sha', ''),
                'buildDate' => config('app.build_date', ''),
                'cfAccessEnabled' => (bool) config('services.cloudflare_access.enabled'),
                'adminTimezone' => Timezone::admin(),
            ],
            'manifest' => [
                'navigation' => [
                    'sidebar' => $manifest['navigation']['sidebar'] ?? [],
                    'mobile' => $manifest['navigation']['mobile'] ?? [],
                ],
                'admin_tabs' => $manifest['admin_tabs'] ?? [],
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_admin' => (bool) $user->is_admin,
                ] : null,
                'registrationOpen' => app(UserManagementService::class)->isRegistrationOpen(),
                'authMode' => app(UserManagementService::class)->registrationMode(),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}
