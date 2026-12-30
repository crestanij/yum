<?php

use App\Http\Controllers\Admin\AdminAboutController;
use App\Http\Controllers\Admin\AdminLoginLogController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeImportController;
use App\Http\Controllers\RecipeLogController;
use App\Http\Controllers\SharedRecipeController;
use App\Http\Controllers\SourceController;
use Illuminate\Support\Facades\Route;

// Public read-only shared recipe card (opt-in per recipe via share_token)
Route::get('/s/{token}', [SharedRecipeController::class, 'show'])->name('shared.recipe');
Route::get('/s/{token}/media/{path}', [MediaController::class, 'shared'])
    ->where('path', '.*')
    ->name('shared.media');

// Guest authentication routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

// Authenticated shared family cookbook routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Media serving for private recipe photos
    Route::get('/media/{path}', [MediaController::class, 'show'])
        ->where('path', '.*')
        ->name('media.show');

    // Cookbook & Recipes
    Route::get('/', [RecipeController::class, 'index'])->name('recipes.index');
    Route::get('/recipes/random', [RecipeController::class, 'random'])->name('recipes.random');
    Route::get('/recipes/create', [RecipeController::class, 'create'])->name('recipes.create');
    Route::post('/recipes', [RecipeController::class, 'store'])->name('recipes.store');
    Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->name('recipes.show');
    Route::get('/recipes/{recipe}/edit', [RecipeController::class, 'edit'])->name('recipes.edit');
    Route::put('/recipes/{recipe}', [RecipeController::class, 'update'])->name('recipes.update');
    Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy'])->name('recipes.destroy');
    Route::post('/recipes/{recipe}/favorite', [RecipeController::class, 'toggleFavorite'])->name('recipes.favorite');
    Route::post('/recipes/{recipe}/share', [RecipeController::class, 'toggleShare'])->name('recipes.share');
    Route::delete('/recipes/{recipe}/photos/{photo}', [RecipeController::class, 'deletePhoto'])->name('recipes.photos.destroy');

    // Cooking Logs ("Make Notes")
    Route::post('/recipes/{recipe}/logs', [RecipeLogController::class, 'store'])->name('recipes.logs.store');
    Route::delete('/recipes/{recipe}/logs/{log}', [RecipeLogController::class, 'destroy'])->name('recipes.logs.destroy');

    // Photo-to-Recipe & URL Importer
    Route::get('/import', [RecipeImportController::class, 'index'])->name('import.index');
    Route::post('/import/photos', [RecipeImportController::class, 'fromPhotos'])->name('import.photos');
    Route::post('/import/url', [RecipeImportController::class, 'fromUrl'])->name('import.url');

    // People & Sources Directory
    Route::get('/sources', [SourceController::class, 'index'])->name('sources.index');
    Route::post('/sources', [SourceController::class, 'store'])->name('sources.store');
    Route::put('/sources/{source}', [SourceController::class, 'update'])->name('sources.update');
    Route::delete('/sources/{source}', [SourceController::class, 'destroy'])->name('sources.destroy');

    // Categories & Tags Management
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::delete('/tags/{tag}', [CategoryController::class, 'destroyTag'])->name('tags.destroy');

    // User Profile & Preferences
    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/settings/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Admin Tooling
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.users.index'))->name('index');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/admin', [AdminUserController::class, 'toggleAdmin'])->name('users.toggle-admin');
        Route::put('/users/{user}/password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('/login-logs', [AdminLoginLogController::class, 'index'])->name('login-logs.index');

        Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');

        Route::get('/about', [AdminAboutController::class, 'show'])->name('about');
    });
});
