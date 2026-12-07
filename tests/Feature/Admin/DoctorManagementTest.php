<?php

use App\Enums\RoleName;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

function doctorAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(RoleName::Admin->value);

    return $user;
}

test('admin can see doctors with their clinic', function () {
    $clinic = Clinic::factory()->create(['name' => 'Poli Anak']);
    Doctor::factory()->for($clinic)->create(['name' => 'dr. Kirana']);

    $this->actingAs(doctorAdmin())
        ->get(route('admin.doctors.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/doctors/Index')
            ->has('doctors.data', 1)
            ->where('doctors.data.0.name', 'dr. Kirana')
            ->where('doctors.data.0.clinic.name', 'Poli Anak')
        );
});

test('doctor filter by clinic and status runs on the server', function () {
    $firstClinic = Clinic::factory()->create();
    $secondClinic = Clinic::factory()->create();

    Doctor::factory()->for($firstClinic)->create(['name' => 'dr. Aktif']);
    Doctor::factory()->for($secondClinic)->inactive()->create(['name' => 'dr. Nonaktif']);

    $this->actingAs(doctorAdmin())
        ->get(route('admin.doctors.index', ['clinic' => $secondClinic->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('doctors.data', 1)
            ->where('doctors.data.0.name', 'dr. Nonaktif')
        );

    $this->actingAs(doctorAdmin())
        ->get(route('admin.doctors.index', ['status' => 'active']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('doctors.data', 1)
            ->where('doctors.data.0.name', 'dr. Aktif')
        );
});

test('admin can create a doctor linked to an active clinic', function () {
    $clinic = Clinic::factory()->create();

    $response = $this->actingAs(doctorAdmin())
        ->post(route('admin.doctors.store'), [
            'code' => ' dr-020 ',
            'name' => 'dr. Baru',
            'specialty' => 'Dokter Umum',
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ]);

    $response->assertRedirect(route('admin.doctors.index'));

    $this->assertDatabaseHas('doctors', [
        'code' => 'DR-020',
        'name' => 'dr. Baru',
        'clinic_id' => $clinic->id,
    ]);
});

test('a new doctor cannot use an inactive or soft-deleted clinic', function (bool $deleted) {
    $clinic = Clinic::factory()->create(['is_active' => false]);

    if ($deleted) {
        $clinic->delete();
    }

    $this->actingAs(doctorAdmin())
        ->post(route('admin.doctors.store'), [
            'code' => 'DR-021',
            'name' => 'dr. Gagal',
            'specialty' => 'Dokter Umum',
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('clinic_id');
})->with([
    'inactive clinic' => [false],
    'soft-deleted clinic' => [true],
]);

test('an existing doctor can keep an inactive clinic while editing other fields', function () {
    $clinic = Clinic::factory()->inactive()->create();
    $doctor = Doctor::factory()->for($clinic)->create(['name' => 'dr. Lama']);

    $this->actingAs(doctorAdmin())
        ->put(route('admin.doctors.update', $doctor), [
            'code' => $doctor->code,
            'name' => 'dr. Nama Baru',
            'specialty' => $doctor->specialty,
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.doctors.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'name' => 'dr. Nama Baru',
        'clinic_id' => $clinic->id,
    ]);
});

test('doctor code must be unique', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(doctorAdmin())
        ->post(route('admin.doctors.store'), [
            'code' => $doctor->code,
            'name' => 'dr. Duplikat',
            'specialty' => 'Dokter Umum',
            'clinic_id' => $doctor->clinic_id,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('code');
});

test('deleting a doctor is a soft delete and keeps the schedules', function () {
    $doctor = Doctor::factory()->create();
    $schedule = DoctorSchedule::factory()->for($doctor)->create();

    $this->actingAs(doctorAdmin())
        ->delete(route('admin.doctors.destroy', $doctor))
        ->assertRedirect(route('admin.doctors.index'));

    $this->assertSoftDeleted('doctors', ['id' => $doctor->id]);
    $this->assertDatabaseHas('doctor_schedules', ['id' => $schedule->id]);
});

test('guests and non-admin roles cannot manage doctors', function (?RoleName $role) {
    if ($role === null) {
        $this->get(route('admin.doctors.index'))->assertRedirect(route('login'));

        return;
    }

    $user = User::factory()->create();
    $user->assignRole($role->value);

    $this->actingAs($user)
        ->get(route('admin.doctors.index'))
        ->assertForbidden();
})->with([
    'guest' => [null],
    'registrar' => [RoleName::Registrar],
    'nurse' => [RoleName::Nurse],
    'patient' => [RoleName::Patient],
    'management' => [RoleName::Management],
]);
