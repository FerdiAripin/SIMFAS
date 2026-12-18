<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\ActivityLogController as SuperAdminActivityLogController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\IntegrationController as SuperAdminIntegrationController;
use App\Http\Controllers\SuperAdmin\PermissionController as SuperAdminPermissionController;
use App\Http\Controllers\SuperAdmin\RoleController as SuperAdminRoleController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->hasRole('peminjam') && ! $user->hasVerifiedEmail()) {
        return redirect()->route('verification.notice');
    }

    if ($user->hasRole('super_admin')) {
        return redirect()->route('super-admin.dashboard');
    }

    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {
        Route::get('dashboard', SuperAdminDashboardController::class)->name('dashboard');

        Route::resource('users', SuperAdminUserController::class)->except(['show']);

        Route::resource('roles', SuperAdminRoleController::class)->only(['index', 'edit', 'update']);

        Route::resource('permissions', SuperAdminPermissionController::class)->only(['index', 'store', 'destroy']);

        Route::get('integrations', [SuperAdminIntegrationController::class, 'index'])->name('integrations.index');
        Route::put('integrations/{group}', [SuperAdminIntegrationController::class, 'update'])
            ->where('group', 'whatsapp|google-calendar|email')
            ->name('integrations.update');
        Route::post('integrations/{group}/test', [SuperAdminIntegrationController::class, 'test'])
            ->where('group', 'whatsapp|google-calendar|email')
            ->name('integrations.test');

        Route::get('activity-logs', [SuperAdminActivityLogController::class, 'index'])->name('activity-logs.index');
    });

require __DIR__ . '/auth.php';
