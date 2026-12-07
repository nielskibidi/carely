<?php

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

test('the seeders create the five carely roles', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    expect(Role::pluck('name')->sort()->values()->all())->toBe([
        'admin',
        'management',
        'nurse',
        'patient',
        'registrar',
    ]);
});

test('the seeders create only the permissions defined for carely', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    expect(Permission::pluck('name')->sort()->values()->all())->toBe([
        'master-data.manage',
        'patients.edit-identity',
        'patients.view-full',
    ]);
});

test('the seeders can be run repeatedly without creating duplicates', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Role::count())->toBe(5)
        ->and(Permission::count())->toBe(3)
        ->and(User::count())->toBe(5)
        ->and(User::where('email', 'admin@carely.test')->count())->toBe(1);
});

test('a user can be assigned a role', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Registrar->value);

    expect($user->fresh()->hasRole(RoleName::Registrar->value))->toBeTrue();
});

test('roles receive the permissions defined in the role enum', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $admin = User::factory()->create();
    $admin->assignRole(RoleName::Admin->value);

    $registrar = User::factory()->create();
    $registrar->assignRole(RoleName::Registrar->value);

    expect($admin->can(PermissionName::ViewFullPatient->value))->toBeTrue()
        ->and($admin->can(PermissionName::EditPatientIdentity->value))->toBeTrue()
        ->and($admin->can(PermissionName::ManageMasterData->value))->toBeTrue()
        ->and($registrar->can(PermissionName::ViewFullPatient->value))->toBeTrue()
        ->and($registrar->can(PermissionName::EditPatientIdentity->value))->toBeFalse()
        ->and($registrar->can(PermissionName::ManageMasterData->value))->toBeFalse();
});

test('roles without permissions do not get access', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    foreach ([RoleName::Patient, RoleName::Nurse, RoleName::Management] as $roleName) {
        $user = User::factory()->create();
        $user->assignRole($roleName->value);

        expect($user->can(PermissionName::ViewFullPatient->value))->toBeFalse()
            ->and($user->can(PermissionName::EditPatientIdentity->value))->toBeFalse();
    }
});

test('the seeded development accounts can still authenticate', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->post(route('login.store'), [
        'email' => 'admin@carely.test',
        'password' => UserSeeder::DEVELOPMENT_PASSWORD,
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});
