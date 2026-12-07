<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

test('an unknown url returns a 404 with the Indonesian not found page', function () {
    $response = $this->get('/halaman-yang-tidak-ada');

    $response->assertNotFound()
        ->assertSee('Halaman Tidak Ditemukan')
        ->assertSee('Halaman yang Anda cari tidak tersedia atau mungkin telah dipindahkan.')
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/NotFound')
            ->where('status', 404)
            ->where('title', 'Halaman Tidak Ditemukan')
            ->where('description', 'Halaman yang Anda cari tidak tersedia atau mungkin telah dipindahkan.')
            ->where('homeLabel', 'Kembali ke Beranda')
            ->where('homeUrl', route('home'))
        );
});

test('the not found page does not expose technical exception details', function () {
    $response = $this->get('/halaman-yang-tidak-ada');

    $response->assertNotFound()
        ->assertDontSee('NotFoundHttpException')
        ->assertDontSee('RouteNotFoundException')
        ->assertDontSee('vendor/laravel');
});

test('an inertia request receives the not found component with the original status', function () {
    $response = $this->withHeader('X-Inertia', 'true')->get('/halaman-yang-tidak-ada');

    $response->assertNotFound()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'errors/NotFound');
});

test('missing urls keep a JSON response for API clients', function () {
    $response = $this->getJson('/halaman-yang-tidak-ada');

    $response->assertNotFound()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonStructure(['message']);
});

test('the forbidden page keeps working alongside the not found page', function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/Forbidden')
            ->where('status', 403)
            ->where('title', 'Anda tidak punya akses ke halaman ini.')
            ->where('homeUrl', route('home'))
        );
});
