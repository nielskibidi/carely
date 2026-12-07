<?php

use App\Enums\RoleName;
use App\Http\Controllers\Admin\ClinicController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\DoctorScheduleController;
use App\Http\Controllers\Staff\PatientController;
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

Route::middleware(['auth', 'verified', 'role:admin|registrar'])
    ->prefix('staff')
    ->name('staff.')
    ->group(function () {
        Route::get('patients', [PatientController::class, 'index'])
            ->middleware('throttle:120,1')
            ->name('patients.index');
        Route::get('patients/create', [PatientController::class, 'create'])->name('patients.create');
        Route::post('patients', [PatientController::class, 'store'])->name('patients.store');
        Route::get('patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
        Route::put('patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    });

require __DIR__.'/settings.php';
