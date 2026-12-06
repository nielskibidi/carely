<?php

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

test('an account without a role sees the Indonesian forbidden page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertForbidden()
        ->assertSee('Anda tidak punya akses ke halaman ini.')
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/Forbidden')
            ->where('status', 403)
            ->where('title', 'Anda tidak punya akses ke halaman ini.')
            ->where('description', 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Kembali ke beranda untuk melanjutkan.')
            ->where('homeLabel', 'Kembali ke beranda')
            ->where('homeUrl', route('home'))
        );
});

test('an account with an unrecognized role sees the forbidden page and a safe way back', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('legacy-clerk', 'web'));

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/Forbidden')
            ->where('title', 'Anda tidak punya akses ke halaman ini.')
            ->where('homeUrl', route('home'))
        );
});
