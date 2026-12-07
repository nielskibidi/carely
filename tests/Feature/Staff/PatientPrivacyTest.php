<?php

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

function privacyUser(RoleName $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('NIK and phone are masked when the user lacks patients.view-full', function () {
    $registrarRole = Role::findByName(RoleName::Registrar->value, 'web');
    $registrarRole->revokePermissionTo(PermissionName::ViewFullPatient->value);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Patient::factory()->create([
        'nik' => '6171010101010001',
        'phone' => '081234567890',
    ]);

    $this->actingAs(privacyUser(RoleName::Registrar))
        ->get(route('staff.patients.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('patients.data.0.nik', '6171********0001')
            ->where('patients.data.0.phone', '0812******90'));
});

test('holders of patients.view-full see the full NIK and phone', function (RoleName $role) {
    Patient::factory()->create([
        'nik' => '6171010101010001',
        'phone' => '081234567890',
    ]);

    $this->actingAs(privacyUser($role))
        ->get(route('staff.patients.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('patients.data.0.nik', '6171010101010001')
            ->where('patients.data.0.phone', '081234567890'));
})->with([
    'registrar' => RoleName::Registrar,
    'admin' => RoleName::Admin,
]);
