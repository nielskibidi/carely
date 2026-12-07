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

function scheduleAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(RoleName::Admin->value);

    return $user;
}

test('admin can see schedules with doctor, clinic, day, and time', function () {
    $clinic = Clinic::factory()->create(['name' => 'Poli Mata']);
    $doctor = Doctor::factory()->for($clinic)->create(['name' => 'dr. Laras']);
    DoctorSchedule::factory()->for($doctor)->create([
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
        'quota' => 20,
        'slot_minutes' => 10,
    ]);

    $this->actingAs(scheduleAdmin())
        ->get(route('admin.schedules.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/schedules/Index')
            ->has('schedules.data', 1)
            ->where('schedules.data.0.doctor.name', 'dr. Laras')
            ->where('schedules.data.0.clinic.name', 'Poli Mata')
            ->where('schedules.data.0.day_of_week', 1)
            ->where('schedules.data.0.start_time', '08:00:00')
            ->where('schedules.data.0.quota', 20)
        );
});

test('schedule filters by doctor, clinic, and day run on the server', function () {
    $firstClinic = Clinic::factory()->create();
    $secondClinic = Clinic::factory()->create();
    $firstDoctor = Doctor::factory()->for($firstClinic)->create();
    $secondDoctor = Doctor::factory()->for($secondClinic)->create();

    DoctorSchedule::factory()->for($firstDoctor)->create(['day_of_week' => 1, 'start_time' => '08:00:00']);
    DoctorSchedule::factory()->for($secondDoctor)->create(['day_of_week' => 3, 'start_time' => '09:00:00']);

    $this->actingAs(scheduleAdmin())
        ->get(route('admin.schedules.index', ['clinic' => $secondClinic->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('schedules.data', 1)
            ->where('schedules.data.0.doctor.id', $secondDoctor->id)
        );

    $this->actingAs(scheduleAdmin())
        ->get(route('admin.schedules.index', ['day' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('schedules.data', 1)
            ->where('schedules.data.0.doctor.id', $firstDoctor->id)
        );
});

test('admin can create a schedule and quota', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(scheduleAdmin())
        ->post(route('admin.schedules.store'), [
            'doctor_id' => $doctor->id,
            'day_of_week' => 2,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'quota' => 15,
            'slot_minutes' => 15,
        ])
        ->assertRedirect(route('admin.schedules.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('doctor_schedules', [
        'doctor_id' => $doctor->id,
        'day_of_week' => 2,
        'start_time' => '09:00:00',
        'end_time' => '12:00:00',
        'quota' => 15,
        'slot_minutes' => 15,
    ]);
});

test('admin can update a schedule quota', function () {
    $schedule = DoctorSchedule::factory()->create(['quota' => 10, 'slot_minutes' => 10]);

    $this->actingAs(scheduleAdmin())
        ->put(route('admin.schedules.update', $schedule), [
            'doctor_id' => $schedule->doctor_id,
            'day_of_week' => $schedule->day_of_week,
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,
            'quota' => 25,
            'slot_minutes' => 12,
        ])
        ->assertRedirect(route('admin.schedules.index'));

    $this->assertDatabaseHas('doctor_schedules', [
        'id' => $schedule->id,
        'quota' => 25,
        'slot_minutes' => 12,
    ]);
});

test('end time must be after start time', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(scheduleAdmin())
        ->post(route('admin.schedules.store'), [
            'doctor_id' => $doctor->id,
            'day_of_week' => 1,
            'start_time' => '10:00',
            'end_time' => '09:00',
            'quota' => 10,
            'slot_minutes' => 10,
        ])
        ->assertSessionHasErrors('end_time');
});

test('quota and slot duration must be positive', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(scheduleAdmin())
        ->post(route('admin.schedules.store'), [
            'doctor_id' => $doctor->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'quota' => 0,
            'slot_minutes' => 0,
        ])
        ->assertSessionHasErrors(['quota', 'slot_minutes']);
});

test('the same doctor, day, and start time cannot be scheduled twice', function () {
    $doctor = Doctor::factory()->create();
    $schedule = DoctorSchedule::factory()->for($doctor)->create([
        'day_of_week' => 4,
        'start_time' => '13:00:00',
        'end_time' => '15:00:00',
    ]);

    $this->actingAs(scheduleAdmin())
        ->post(route('admin.schedules.store'), [
            'doctor_id' => $doctor->id,
            'day_of_week' => 4,
            'start_time' => '13:00',
            'end_time' => '16:00',
            'quota' => 12,
            'slot_minutes' => 10,
        ])
        ->assertSessionHasErrors('start_time');

    expect($schedule->fresh())->not->toBeNull();
});

test('a new schedule cannot use an inactive or soft-deleted doctor', function (bool $deleted) {
    $doctor = Doctor::factory()->create(['is_active' => false]);

    if ($deleted) {
        $doctor->delete();
    }

    $this->actingAs(scheduleAdmin())
        ->post(route('admin.schedules.store'), [
            'doctor_id' => $doctor->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'quota' => 10,
            'slot_minutes' => 10,
        ])
        ->assertSessionHasErrors('doctor_id');
})->with([
    'inactive doctor' => [false],
    'soft-deleted doctor' => [true],
]);

test('admin can hard delete a schedule', function () {
    $schedule = DoctorSchedule::factory()->create();

    $this->actingAs(scheduleAdmin())
        ->delete(route('admin.schedules.destroy', $schedule))
        ->assertRedirect(route('admin.schedules.index'));

    $this->assertDatabaseMissing('doctor_schedules', ['id' => $schedule->id]);
});

test('guests and non-admin roles cannot manage schedules', function (?RoleName $role) {
    if ($role === null) {
        $this->get(route('admin.schedules.index'))->assertRedirect(route('login'));

        return;
    }

    $user = User::factory()->create();
    $user->assignRole($role->value);

    $this->actingAs($user)
        ->get(route('admin.schedules.index'))
        ->assertForbidden();
})->with([
    'guest' => [null],
    'registrar' => [RoleName::Registrar],
    'nurse' => [RoleName::Nurse],
    'patient' => [RoleName::Patient],
    'management' => [RoleName::Management],
]);
