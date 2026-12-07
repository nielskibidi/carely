<?php

use App\Enums\RoleName;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

function masterDataNonAdmin(RoleName $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('non-admin roles cannot reach write endpoints directly', function (RoleName $role) {
    $clinic = Clinic::factory()->create();
    $doctor = Doctor::factory()->for($clinic)->create();
    $schedule = DoctorSchedule::factory()->for($doctor)->create();
    $user = masterDataNonAdmin($role);

    $this->actingAs($user)
        ->post(route('admin.clinics.store'), [
            'code' => 'CLN-999',
            'name' => 'Poli Tidak Sah',
            'is_active' => true,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('admin.doctors.update', $doctor), [
            'code' => $doctor->code,
            'name' => 'Nama Tidak Sah',
            'specialty' => $doctor->specialty,
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.schedules.destroy', $schedule))
        ->assertForbidden();

    $this->assertDatabaseHas('clinics', ['id' => $clinic->id]);
    $this->assertDatabaseHas('doctors', ['id' => $doctor->id, 'name' => $doctor->name]);
    $this->assertDatabaseHas('doctor_schedules', ['id' => $schedule->id]);
})->with([
    'registrar' => [RoleName::Registrar],
    'nurse' => [RoleName::Nurse],
    'patient' => [RoleName::Patient],
    'management' => [RoleName::Management],
]);

test('an admin can open the create and edit forms', function () {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::Admin->value);

    $clinic = Clinic::factory()->create();
    $doctor = Doctor::factory()->for($clinic)->create();
    $schedule = DoctorSchedule::factory()->for($doctor)->create();

    $this->actingAs($admin)->get(route('admin.clinics.create'))->assertOk();
    $this->actingAs($admin)->get(route('admin.clinics.edit', $clinic))->assertOk();
    $this->actingAs($admin)->get(route('admin.doctors.create'))->assertOk();
    $this->actingAs($admin)->get(route('admin.doctors.edit', $doctor))->assertOk();
    $this->actingAs($admin)->get(route('admin.schedules.create'))->assertOk();
    $this->actingAs($admin)->get(route('admin.schedules.edit', $schedule))->assertOk();
});
