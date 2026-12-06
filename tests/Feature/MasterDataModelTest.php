<?php

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Database\QueryException;

test('a doctor belongs to a clinic and a schedule belongs to a doctor', function () {
    $clinic = Clinic::factory()->create();
    $doctor = Doctor::factory()->for($clinic)->create();
    $schedule = DoctorSchedule::factory()->for($doctor)->create();

    expect($doctor->clinic->is($clinic))->toBeTrue()
        ->and($schedule->doctor->is($doctor))->toBeTrue()
        ->and($clinic->doctors)->toHaveCount(1)
        ->and($doctor->schedules)->toHaveCount(1);
});

test('a doctor schedule cannot repeat the same weekday and start time for a doctor', function () {
    $schedule = DoctorSchedule::factory()->create();

    DoctorSchedule::factory()->create([
        'doctor_id' => $schedule->doctor_id,
        'day_of_week' => $schedule->day_of_week,
        'start_time' => $schedule->start_time,
    ]);
})->throws(QueryException::class);

test('clinics and doctors are soft deleted instead of removed', function () {
    $doctor = Doctor::factory()->create();
    $clinic = $doctor->clinic;

    $doctor->delete();
    $clinic->delete();

    expect(Doctor::count())->toBe(0)
        ->and(Clinic::count())->toBe(0)
        ->and(Doctor::withTrashed()->count())->toBe(1)
        ->and(Clinic::withTrashed()->count())->toBe(1);
});

test('clinic codes must be unique', function () {
    $clinic = Clinic::factory()->create();

    Clinic::factory()->create(['code' => $clinic->code]);
})->throws(QueryException::class);
