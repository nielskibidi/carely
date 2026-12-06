<?php

use App\Enums\RoleName;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

$dashboardRoles = implode('|', array_map(
    fn (RoleName $role): string => $role->value,
    RoleName::cases(),
));

Route::middleware(['auth', 'verified', 'role:'.$dashboardRoles])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
