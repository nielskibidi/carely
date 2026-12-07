<?php

use App\Enums\Gender;
use App\Enums\InsuranceType;
use App\Models\Patient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('a patient stores a six digit medical record number and casts enums', function () {
    $patient = Patient::factory()->create([
        'medical_record_no' => '000123',
        'nik' => '6171010101010001',
        'gender' => Gender::Female,
    ]);

    expect($patient->medical_record_no)->toBe('000123')
        ->and($patient->gender)->toBe(Gender::Female)
        ->and($patient->insurance_type)->toBe(InsuranceType::None)
        ->and($patient->is_incomplete)->toBeFalse();
});

test('patients are soft deleted instead of removed', function () {
    $patient = Patient::factory()->create();

    $patient->delete();

    expect(Patient::query()->count())->toBe(0)
        ->and(Patient::withTrashed()->count())->toBe(1);
});

test('the medical record number and NIK are unique', function () {
    Patient::factory()->create([
        'medical_record_no' => '000001',
        'nik' => '6171010101010001',
    ]);

    expect(fn () => Patient::factory()->create(['medical_record_no' => '000001']))
        ->toThrow(UniqueConstraintViolationException::class);

    expect(fn () => Patient::factory()->create(['nik' => '6171010101010001']))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('an incomplete IGD patient can be stored without identity or contact data', function () {
    $patient = Patient::factory()->incomplete()->create();

    expect($patient->nik)->toBeNull()
        ->and($patient->birth_place)->toBeNull()
        ->and($patient->birth_date)->toBeNull()
        ->and($patient->address)->toBeNull()
        ->and($patient->phone)->toBeNull()
        ->and($patient->estimated_age)->toBeInt()
        ->and($patient->is_incomplete)->toBeTrue();
});

test('the medical record number sequence starts at zero', function () {
    expect(DB::table('sequences')->where('name', 'medical_record_no')->value('value'))
        ->toBe(0);
});
