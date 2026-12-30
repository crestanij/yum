<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\RecipeLog;
use App\Models\RecipePhoto;
use App\Models\Source;
use App\Models\User;
use App\Services\RecipeExtraction\RecipeExtractionManager;
use Inertia\Inertia;
use Inertia\Response;

class AdminAboutController extends Controller
{
    public function show(RecipeExtractionManager $extractionManager): Response
    {
        return Inertia::render('Admin/About', [
            'system' => [
                'app_name' => config('app.name', 'Yum'),
                'version' => config('app.version', '0.1.0'),
                'build_sha' => config('app.build_sha', ''),
                'build_date' => config('app.build_date', ''),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'auth_mode' => 'Invite-Only Multi-User (Shared Family Cookbook)',
                'cloudflare_access_enabled' => (bool) config('services.cloudflare_access.enabled'),
                'ai_status' => $extractionManager->statusSummary(),
            ],
            'stats' => [
                'users' => User::query()->count(),
                'recipes' => Recipe::query()->count(),
                'categories' => Category::query()->count(),
                'sources' => Source::query()->count(),
                'photos' => RecipePhoto::query()->count(),
                'logs' => RecipeLog::query()->count(),
            ],
        ]);
    }
}
