<?php

use App\Enums\RoleName;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

function clinicAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(RoleName::Admin->value);

    return $user;
}

test('admin can see the clinic list with server-side pagination', function () {
    Clinic::factory()->count(3)->create();

    $this->actingAs(clinicAdmin())
        ->get(route('admin.clinics.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/clinics/Index')
            ->has('clinics.data', 3)
            ->where('clinics.per_page', 10)
            ->where('filters.status', 'all')
        );
});

test('clinic search and status filters run on the server', function () {
    Clinic::factory()->create(['name' => 'Poli Mata', 'code' => 'CLN-901']);
    Clinic::factory()->inactive()->create(['name' => 'Poli Gigi', 'code' => 'CLN-902']);

    $this->actingAs(clinicAdmin())
        ->get(route('admin.clinics.index', ['search' => 'Mata']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('clinics.data', 1)
            ->where('clinics.data.0.name', 'Poli Mata')
        );

    $this->actingAs(clinicAdmin())
        ->get(route('admin.clinics.index', ['status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('clinics.data', 1)
            ->where('clinics.data.0.name', 'Poli Gigi')
        );
});

test('admin can create a clinic and the code is normalized', function () {
    $response = $this->actingAs(clinicAdmin())
        ->post(route('admin.clinics.store'), [
            'code' => ' cln-010 ',
            'name' => 'Poli Jantung',
            'is_active' => true,
        ]);

    $response->assertRedirect(route('admin.clinics.index'));
    $response->assertSessionHas('inertia.flash_data', fn (array $flash): bool => ($flash['toast']['type'] ?? null) === 'success');

    $this->assertDatabaseHas('clinics', [
        'code' => 'CLN-010',
        'name' => 'Poli Jantung',
        'is_active' => true,
    ]);
});

test('clinic code must be unique, including soft-deleted clinics', function () {
    $clinic = Clinic::factory()->create(['code' => 'CLN-011']);
    $clinic->delete();

    $this->actingAs(clinicAdmin())
        ->post(route('admin.clinics.store'), [
            'code' => 'CLN-011',
            'name' => 'Poli Baru',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('code');
});

test('admin can update a clinic and deactivate it', function () {
    $clinic = Clinic::factory()->create(['name' => 'Poli Lama']);

    $response = $this->actingAs(clinicAdmin())
        ->put(route('admin.clinics.update', $clinic), [
            'code' => $clinic->code,
            'name' => 'Poli Baru',
            'is_active' => false,
        ]);

    $response->assertRedirect(route('admin.clinics.index'));

    $this->assertDatabaseHas('clinics', [
        'id' => $clinic->id,
        'name' => 'Poli Baru',
        'is_active' => false,
    ]);
});

test('an unused clinic can be soft deleted', function () {
    $clinic = Clinic::factory()->create();

    $this->actingAs(clinicAdmin())
        ->delete(route('admin.clinics.destroy', $clinic))
        ->assertRedirect(route('admin.clinics.index'));

    $this->assertSoftDeleted('clinics', ['id' => $clinic->id]);
});

test('a clinic that is still used by a doctor cannot be deleted', function (bool $doctorIsTrashed) {
    $clinic = Clinic::factory()->create();
    $doctor = Doctor::factory()->for($clinic)->create();

    if ($doctorIsTrashed) {
        $doctor->delete();
    }

    $response = $this->actingAs(clinicAdmin())
        ->delete(route('admin.clinics.destroy', $clinic));

    $response->assertRedirect();
    $response->assertSessionHas('inertia.flash_data', fn (array $flash): bool => ($flash['toast']['type'] ?? null) === 'error');

    $this->assertNotSoftDeleted('clinics', ['id' => $clinic->id]);
})->with([
    'active doctor' => [false],
    'soft-deleted doctor' => [true],
]);

test('guests are redirected and non-admin roles are forbidden from clinic management', function (?RoleName $role) {
    if ($role === null) {
        $this->get(route('admin.clinics.index'))->assertRedirect(route('login'));

        return;
    }

    $user = User::factory()->create();
    $user->assignRole($role->value);

    $this->actingAs($user)
        ->get(route('admin.clinics.index'))
        ->assertForbidden();
})->with([
    'guest' => [null],
    'registrar' => [RoleName::Registrar],
    'nurse' => [RoleName::Nurse],
    'patient' => [RoleName::Patient],
    'management' => [RoleName::Management],
]);
