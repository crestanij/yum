<?php

use App\Core\Http\Controllers\Admin\AboutController;
use App\Core\Http\Controllers\Admin\BackupController;
use App\Core\Http\Controllers\Admin\LoginLogController;
use App\Core\Http\Controllers\Admin\SystemController;
use App\Core\Http\Controllers\Admin\UserController;
use App\Core\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Core\Http\Controllers\Auth\RegisteredUserController;
use App\Core\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Self-service user settings
    Route::redirect('/settings', '/settings/profile')->name('settings.index');
    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/settings/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Isolated Admin Hub
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::redirect('/', '/admin/users')->name('index');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'createSnapshot'])->name('backups.store');
        Route::get('/backups/download-fresh', [BackupController::class, 'downloadFreshZip'])->name('backups.download-fresh');
        Route::get('/backups/download/{filename}', [BackupController::class, 'downloadZip'])->name('backups.download');
        Route::get('/backups/export-json', [BackupController::class, 'exportJson'])->name('backups.export-json');
        Route::get('/backups/export/{exporterKey}', [BackupController::class, 'exportCustom'])->name('backups.export-custom');
        Route::post('/backups/restore', [BackupController::class, 'restore'])->name('backups.restore');

        Route::get('/system', [SystemController::class, 'index'])->name('system.index');
        Route::post('/system/failed-jobs/retry-all', [SystemController::class, 'retryAllJobs'])->name('system.retry-all');
        Route::post('/system/failed-jobs/{id}/retry', [SystemController::class, 'retryJob'])->name('system.retry-job');
        Route::delete('/system/failed-jobs', [SystemController::class, 'flushJobs'])->name('system.flush-jobs');

        Route::get('/login-logs', [LoginLogController::class, 'index'])->name('login-logs.index');
        Route::delete('/login-logs', [LoginLogController::class, 'clear'])->name('login-logs.clear');

        Route::get('/about', [AboutController::class, 'index'])->name('about');
    });
});
