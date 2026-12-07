<?php

use App\Enums\RoleName;
use App\Http\Controllers\Admin\ClinicController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\DoctorScheduleController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

$dashboardRoles = implode('|', array_map(
    fn (RoleName $role): string => $role->value,
    RoleName::cases(),
));

Route::middleware(['auth', 'verified', 'role:'.$dashboardRoles])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'role:admin', 'permission:master-data.manage'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('clinics', ClinicController::class)->except(['show']);
        Route::resource('doctors', DoctorController::class)->except(['show']);
        Route::resource('schedules', DoctorScheduleController::class)->except(['show']);
    });

require __DIR__.'/settings.php';
