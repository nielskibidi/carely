<?php

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Spatie\Permission\Models\Role;

test('the master data seeder creates sample clinics', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Clinic::count())->toBeGreaterThanOrEqual(5)
        ->and(Clinic::where('code', 'CLN-001')->where('is_active', true)->exists())->toBeTrue()
        ->and(Clinic::where('is_active', false)->exists())->toBeTrue();
});

test('the master data seeder creates sample doctors with active and inactive examples', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Doctor::count())->toBeGreaterThanOrEqual(5)
        ->and(Doctor::where('is_active', true)->exists())->toBeTrue()
        ->and(Doctor::where('is_active', false)->exists())->toBeTrue();
});

test('every seeded doctor belongs to a valid clinic', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Doctor::whereDoesntHave('clinic')->count())->toBe(0);

    Doctor::with('clinic')->each(function (Doctor $doctor) {
        expect($doctor->clinic)->not->toBeNull()
            ->and($doctor->clinic->is(Clinic::find($doctor->clinic_id)))->toBeTrue();
    });
});

test('the master data seeder creates doctor schedules', function () {
    $this->seed(DatabaseSeeder::class);

    expect(DoctorSchedule::count())->toBeGreaterThanOrEqual(10);
});

test('every seeded schedule belongs to a valid doctor', function () {
    $this->seed(DatabaseSeeder::class);

    expect(DoctorSchedule::whereDoesntHave('doctor')->count())->toBe(0);

    DoctorSchedule::with('doctor')->each(function (DoctorSchedule $schedule) {
        expect($schedule->doctor)->not->toBeNull()
            ->and($schedule->doctor->is(Doctor::find($schedule->doctor_id)))->toBeTrue();
    });
});

test('seeded schedules have a valid weekday, time range, quota, and slot duration', function () {
    $this->seed(DatabaseSeeder::class);

    expect(DoctorSchedule::count())->toBeGreaterThan(0);

    DoctorSchedule::each(function (DoctorSchedule $schedule) {
        expect($schedule->day_of_week)->toBeGreaterThanOrEqual(1)
            ->and($schedule->day_of_week)->toBeLessThanOrEqual(7)
            ->and(strtotime($schedule->start_time))->toBeLessThan(strtotime($schedule->end_time))
            ->and($schedule->quota)->toBeGreaterThan(0)
            ->and($schedule->slot_minutes)->toBeGreaterThan(0);
    });
});

test('running the master data seeder twice does not create duplicates', function () {
    $this->seed(DatabaseSeeder::class);

    $counts = [
        'clinics' => Clinic::count(),
        'doctors' => Doctor::count(),
        'schedules' => DoctorSchedule::count(),
    ];

    $this->seed(DatabaseSeeder::class);

    expect([
        'clinics' => Clinic::count(),
        'doctors' => Doctor::count(),
        'schedules' => DoctorSchedule::count(),
    ])->toBe($counts);
});

test('the seeder keeps master data it does not manage and does not overwrite seeded rows', function () {
    $manualClinic = Clinic::factory()->create(['code' => 'MANUAL-CLINIC']);
    $manualDoctor = Doctor::factory()->for($manualClinic)->create(['code' => 'MANUAL-DOCTOR']);
    $manualSchedule = DoctorSchedule::factory()->for($manualDoctor)->create();

    $seededClinic = Clinic::factory()->create(['code' => 'CLN-001', 'name' => 'Nama Klinik Sebelumnya']);
    $seededClinic->update(['name' => 'Nama Klinik Diubah Manual']);

    $this->seed(DatabaseSeeder::class);

    expect(Clinic::whereKey($manualClinic->id)->exists())->toBeTrue()
        ->and(Doctor::whereKey($manualDoctor->id)->exists())->toBeTrue()
        ->and(DoctorSchedule::whereKey($manualSchedule->id)->exists())->toBeTrue()
        ->and(Clinic::where('code', 'CLN-001')->value('name'))->toBe('Nama Klinik Diubah Manual');
});

test('the database seeder still seeds roles and development accounts', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@carely.test')->first();

    expect(Role::count())->toBe(5)
        ->and(User::count())->toBe(5)
        ->and($admin)->not->toBeNull()
        ->and($admin->hasRole('admin'))->toBeTrue();
});
