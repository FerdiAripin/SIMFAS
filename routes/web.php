<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\Peminjam\BookingController as PeminjamBookingController;
use App\Http\Controllers\Peminjam\DashboardController as PeminjamDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Sarpras\DashboardController as SarprasDashboardController;
use App\Http\Controllers\Sarpras\InventoryCategoryController as SarprasInventoryCategoryController;
use App\Http\Controllers\Sarpras\InventoryItemController as SarprasInventoryItemController;
use App\Http\Controllers\Sarpras\RoomController as SarprasRoomController;
use App\Http\Controllers\SuperAdmin\ActivityLogController as SuperAdminActivityLogController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\IntegrationController as SuperAdminIntegrationController;
use App\Http\Controllers\SuperAdmin\PermissionController as SuperAdminPermissionController;
use App\Http\Controllers\SuperAdmin\RoleController as SuperAdminRoleController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use App\Http\Controllers\Peminjam\CalendarController as PeminjamCalendarController;
use App\Http\Middleware\LogSuperAdminActivity;
use App\Http\Controllers\PetugasRuangan\DashboardController as PetugasRuanganDashboardController;
use App\Http\Controllers\PetugasRuangan\RequestController as PetugasRuanganRequestController;
use App\Http\Controllers\PetugasInventaris\DashboardController as PetugasInventarisDashboardController;
use App\Http\Controllers\PetugasInventaris\RequestController as PetugasInventarisRequestController;
use App\Http\Controllers\Sarpras\ApprovalController as SarprasApprovalController;
use App\Http\Controllers\Sarpras\BookingController as SarprasBookingController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('landing');

Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = auth()->user();

    if ($user->hasRole('peminjam')) {
        return $user->hasVerifiedEmail()
            ? redirect()->route('peminjam.dashboard')
            : redirect()->route('verification.notice');
    }

    if ($user->hasRole('super_admin')) {
        return redirect()->route('super-admin.dashboard');
    }

    if ($user->hasRole('petugas_ruangan')) {
        return redirect()->route('petugas-ruangan.dashboard');
    }

    if ($user->hasRole('admin_sarpras')) {
        return redirect()->route('sarpras.dashboard');
    }

    if ($user->hasRole('petugas_inventaris')) {
        return redirect()->route('petugas-inventaris.dashboard');
    }

    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:super_admin', LogSuperAdminActivity::class])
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

Route::middleware(['auth', 'role:admin_sarpras'])
    ->prefix('sarpras')
    ->name('sarpras.')
    ->group(function () {
        Route::get('dashboard', SarprasDashboardController::class)->name('dashboard');
    });

Route::middleware(['auth', 'permission:rooms.manage'])
    ->prefix('sarpras')
    ->name('sarpras.')
    ->group(function () {
        Route::resource('rooms', SarprasRoomController::class)->except(['show']);
    });

Route::middleware(['auth', 'permission:inventory.manage'])
    ->prefix('sarpras')
    ->name('sarpras.')
    ->group(function () {
        Route::resource('inventory-categories', SarprasInventoryCategoryController::class)
            ->only(['index', 'store', 'destroy']);

        Route::resource('inventory-items', SarprasInventoryItemController::class)->except(['show']);
    });

Route::middleware(['auth', 'verified', 'role:peminjam'])
    ->prefix('peminjam')
    ->name('peminjam.')
    ->group(function () {
        Route::get('dashboard', PeminjamDashboardController::class)->name('dashboard');

        Route::get('calendar', [PeminjamCalendarController::class, 'index'])->name('calendar.index');
        Route::get('calendar/events', [PeminjamCalendarController::class, 'events'])->name('calendar.events');

        Route::get('bookings', [PeminjamBookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/create', [PeminjamBookingController::class, 'create'])->name('bookings.create');
        Route::get('bookings/availability', [PeminjamBookingController::class, 'availability'])->name('bookings.availability');
        Route::post('bookings', [PeminjamBookingController::class, 'store'])->name('bookings.store');
        Route::get('bookings/{booking}', [PeminjamBookingController::class, 'show'])->name('bookings.show');
        Route::post('bookings/{booking}/cancel', [PeminjamBookingController::class, 'cancel'])->name('bookings.cancel');
    });

Route::middleware(['auth', 'permission:room-requests.review'])
    ->prefix('petugas-ruangan')
    ->name('petugas-ruangan.')
    ->group(function () {
        Route::get('dashboard', PetugasRuanganDashboardController::class)->name('dashboard');

        Route::get('requests', [PetugasRuanganRequestController::class, 'index'])->name('requests.index');
        Route::get('requests/{bookingRoom}', [PetugasRuanganRequestController::class, 'show'])->name('requests.show');
        Route::post('requests/{bookingRoom}/approve', [PetugasRuanganRequestController::class, 'approve'])->name('requests.approve');
        Route::post('requests/{bookingRoom}/reject', [PetugasRuanganRequestController::class, 'reject'])->name('requests.reject');
    });

Route::middleware(['auth', 'permission:item-requests.review'])
    ->prefix('petugas-inventaris')
    ->name('petugas-inventaris.')
    ->group(function () {
        Route::get('dashboard', PetugasInventarisDashboardController::class)->name('dashboard');

        Route::get('requests', [PetugasInventarisRequestController::class, 'index'])->name('requests.index');
        Route::get('requests/{bookingItem}', [PetugasInventarisRequestController::class, 'show'])->name('requests.show');
        Route::post('requests/{bookingItem}/approve', [PetugasInventarisRequestController::class, 'approve'])->name('requests.approve');
        Route::post('requests/{bookingItem}/reject', [PetugasInventarisRequestController::class, 'reject'])->name('requests.reject');
    });

Route::middleware(['auth', 'permission:bookings.approve'])
    ->prefix('sarpras')
    ->name('sarpras.')
    ->group(function () {
        Route::get('approvals', [SarprasApprovalController::class, 'index'])->name('approvals.index');

        Route::get('approvals/{type}/{id}', [SarprasApprovalController::class, 'show'])
            ->where(['type' => 'room|item', 'id' => '[0-9]+'])
            ->name('approvals.show');
        Route::post('approvals/{type}/{id}/approve', [SarprasApprovalController::class, 'approve'])
            ->where(['type' => 'room|item', 'id' => '[0-9]+'])
            ->name('approvals.approve');
        Route::post('approvals/{type}/{id}/reject', [SarprasApprovalController::class, 'reject'])
            ->where(['type' => 'room|item', 'id' => '[0-9]+'])
            ->name('approvals.reject');
    });

Route::middleware(['auth', 'permission:bookings.monitor'])
    ->prefix('sarpras')
    ->name('sarpras.')
    ->group(function () {
        Route::get('bookings', [SarprasBookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}', [SarprasBookingController::class, 'show'])->name('bookings.show');
    });

require __DIR__ . '/auth.php';
