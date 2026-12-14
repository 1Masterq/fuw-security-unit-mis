<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\LostFoundController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VisitorController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect('/dashboard') : redirect('/login'));
Route::get('/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::get('/register', [AuthController::class, 'showRegister'])->middleware('guest')->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/forgot-password', [AuthController::class, 'showForgot'])->middleware('guest')->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('guest')->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->middleware('guest')->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('guest')->name('password.update');

Route::middleware('auth')->group(function () {
    Route::middleware('role:Student|Staff')->group(function () {
        Route::get('/portal', [PublicPortalController::class, 'index'])->name('portal.index');
        Route::post('/portal/submissions', [PublicPortalController::class, 'store'])->name('portal.store');
        Route::get('/portal/submissions/{submission}', [PublicPortalController::class, 'show'])->name('portal.show');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:System Administrator')->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
        Route::get('/admin/incidents', [AdminController::class, 'incidents'])->name('admin.incidents');
        Route::post('/admin/users', [AdminController::class, 'store'])->name('admin.users.store');
        Route::post('/admin/users/{user}/role', [AdminController::class, 'updateRole'])->name('admin.users.role');
        Route::post('/admin/users/{user}/toggle', [AdminController::class, 'toggle'])->name('admin.users.toggle');
    });

    Route::middleware('role:Chief Security Officer|Supervisor|Gatekeeper')->group(function () {
        Route::resource('visitors', VisitorController::class);
        Route::post('visitors/{visitor}/checkout', [VisitorController::class, 'checkout'])->name('visitors.checkout');
        Route::resource('vehicles', VehicleController::class);
        Route::post('vehicles/{vehicle}/entry', [VehicleController::class, 'entry'])->name('vehicles.entry');
        Route::post('vehicle-movements/{movement}/exit', [VehicleController::class, 'exit'])->name('vehicle-movements.exit');
        Route::post('vehicle-movements/{movement}/handover', [VehicleController::class, 'handover'])->name('vehicle-movements.handover');
    });

    Route::middleware('role:Chief Security Officer|Supervisor|Guard')->group(function () {
        Route::resource('incidents', IncidentController::class);
        Route::post('incidents/{incident}/updates', [IncidentController::class, 'updateProgress'])->name('incidents.updates');
        Route::resource('lost-found', LostFoundController::class);
        Route::post('lost-found/{item}/claims', [LostFoundController::class, 'claim'])->name('lost-found.claim');
        Route::post('lost-found/{item}/handover', [LostFoundController::class, 'handover'])->name('lost-found.handover');
        Route::post('lost-found/{item}/status', [LostFoundController::class, 'status'])->name('lost-found.status');
        Route::get('/duty', [OperationsController::class, 'duty'])->name('duty.index');
        Route::get('/patrols', [OperationsController::class, 'patrols'])->name('patrols.index');
    });

    Route::middleware('role:Chief Security Officer|Supervisor')->group(function () {
        Route::get('/portal-submissions', [PublicPortalController::class, 'adminIndex'])->name('portal.admin.index');
        Route::post('/portal-submissions/{submission}/review', [PublicPortalController::class, 'review'])->name('portal.admin.review');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/csv', [ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/reports/export/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/personnel', [OperationsController::class, 'personnel'])->name('personnel.index');
        Route::get('/keys', [OperationsController::class, 'keys'])->name('keys.index');
        Route::get('/restricted-access', [OperationsController::class, 'access'])->name('access.index');
        Route::post('/operations/{module}', [OperationsController::class, 'store'])->name('operations.store');
    });

    Route::middleware('role:Chief Security Officer')->group(function () {
        Route::get('/cctv', [OperationsController::class, 'cameras'])->name('cctv.index');
    });
});
