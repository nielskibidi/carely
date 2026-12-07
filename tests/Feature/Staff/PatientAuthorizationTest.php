<?php

use App\Enums\RoleName;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

function authorizationUser(RoleName $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('guests are redirected to login', function () {
    $patient = Patient::factory()->create();

    $this->get(route('staff.patients.index'))->assertRedirect(route('login'));
    $this->get(route('staff.patients.create'))->assertRedirect(route('login'));
    $this->post(route('staff.patients.store'))->assertRedirect(route('login'));
    $this->get(route('staff.patients.edit', $patient))->assertRedirect(route('login'));
    $this->put(route('staff.patients.update', $patient))->assertRedirect(route('login'));
});

test('roles outside admin and registrar are forbidden', function (RoleName $role) {
    $patient = Patient::factory()->create();

    $user = authorizationUser($role);

    $this->actingAs($user)->get(route('staff.patients.index'))->assertForbidden();
    $this->actingAs($user)->get(route('staff.patients.create'))->assertForbidden();
    $this->actingAs($user)->post(route('staff.patients.store'))->assertForbidden();
    $this->actingAs($user)->get(route('staff.patients.edit', $patient))->assertForbidden();
    $this->actingAs($user)->put(route('staff.patients.update', $patient))->assertForbidden();
})->with([
    'nurse' => RoleName::Nurse,
    'management' => RoleName::Management,
    'patient' => RoleName::Patient,
]);

test('admin and registrar can open the patient pages', function (RoleName $role) {
    $this->actingAs(authorizationUser($role))
        ->get(route('staff.patients.index'))
        ->assertOk();

    $this->actingAs(authorizationUser($role))
        ->get(route('staff.patients.create'))
        ->assertOk();
})->with([
    'admin' => RoleName::Admin,
    'registrar' => RoleName::Registrar,
]);
