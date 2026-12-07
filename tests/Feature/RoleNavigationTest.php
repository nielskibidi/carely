<?php

use App\Enums\RoleName;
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

function carelyUserWithRole(RoleName $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('each known role lands on the dashboard after login', function (RoleName $role) {
    $user = carelyUserWithRole($role);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
})->with(RoleName::cases());

test('a user without a role is sent to the public page with a warning', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('home', absolute: false));
    $response->assertSessionHas('inertia.flash_data', fn (array $flash): bool => ($flash['toast']['type'] ?? null) === 'warning');
});

test('a user with an unrecognized role is sent to the public page with a warning', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('legacy-clerk', 'web'));

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('home', absolute: false));
    $response->assertSessionHas('inertia.flash_data', fn (array $flash): bool => ($flash['toast']['type'] ?? null) === 'warning');
});

test('the shared navigation follows the role of the signed-in user', function (RoleName $role, array $titles) {
    $user = carelyUserWithRole($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.roles', [$role->value])
            ->where('navigation', fn ($items): bool => collect($items)->pluck('title')->all() === $titles)
        );
})->with([
    'patient' => [RoleName::Patient, ['Beranda', 'Akun']],
    'registrar' => [RoleName::Registrar, ['Dashboard', 'Pasien']],
    'nurse' => [RoleName::Nurse, ['Dashboard']],
    'admin' => [RoleName::Admin, ['Dashboard', 'Poli', 'Dokter', 'Jadwal & Kuota']],
    'management' => [RoleName::Management, ['Dashboard']],
]);

test('users without a recognized role receive no navigation items', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('auth.roles', [])
            ->where('navigation', [])
        );
});

test('the dashboard rejects guests and users without a recognized role', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $withoutRole = User::factory()->create();
    $this->actingAs($withoutRole)
        ->get(route('dashboard'))
        ->assertForbidden();

    $unrecognized = User::factory()->create();
    $unrecognized->assignRole(Role::findOrCreate('legacy-clerk', 'web'));
    $this->actingAs($unrecognized)
        ->get(route('dashboard'))
        ->assertForbidden();
});
