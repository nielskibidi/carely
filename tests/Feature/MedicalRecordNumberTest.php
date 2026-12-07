<?php

use App\Exceptions\DuplicateNikException;
use App\Exceptions\MedicalRecordNumberExhaustedException;
use App\Models\Patient;
use App\Services\MedicalRecordNumberService;
use App\Services\PatientService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->numbers = app(MedicalRecordNumberService::class);
});

test('medical record numbers are sequential and padded to six digits', function () {
    $numbers = DB::transaction(fn (): array => [
        $this->numbers->next(),
        $this->numbers->next(),
    ]);

    expect($numbers)->toBe(['000001', '000002'])
        ->and(DB::table('sequences')->where('name', 'medical_record_no')->value('value'))
        ->toBe(2);
});

test('a rolled back transaction does not consume a number', function () {
    try {
        DB::transaction(function (): void {
            $this->numbers->next();

            throw new RuntimeException('stop');
        });
    } catch (RuntimeException) {
        // The transaction was intentionally aborted.
    }

    expect(DB::table('sequences')->where('name', 'medical_record_no')->value('value'))
        ->toBe(0);
});

test('the generator refuses to exceed the six digit range', function () {
    DB::table('sequences')->where('name', 'medical_record_no')->update(['value' => 999999]);

    expect(fn () => DB::transaction(fn (): string => $this->numbers->next()))
        ->toThrow(MedicalRecordNumberExhaustedException::class);

    expect(DB::table('sequences')->where('name', 'medical_record_no')->value('value'))
        ->toBe(999999);
});

test('creating patients assigns consecutive medical record numbers', function () {
    $service = app(PatientService::class);

    $first = $service->create([
        'full_name' => 'Siti Aminah',
        'gender' => 'female',
        'is_incomplete' => true,
        'estimated_age' => 40,
    ]);

    $second = $service->create([
        'full_name' => 'Budi Santoso',
        'gender' => 'male',
        'is_incomplete' => true,
        'estimated_age' => 35,
    ]);

    expect($first->medical_record_no)->toBe('000001')
        ->and($second->medical_record_no)->toBe('000002');
});

test('a duplicate NIK does not consume a medical record number', function () {
    Patient::factory()->create(['nik' => '6171010101010001']);

    $service = app(PatientService::class);

    try {
        $service->create([
            'nik' => '6171010101010001',
            'full_name' => 'Siti Aminah',
            'gender' => 'female',
            'is_incomplete' => true,
            'estimated_age' => 40,
        ]);
    } catch (DuplicateNikException) {
        // Expected business rule failure.
    }

    expect(DB::table('sequences')->where('name', 'medical_record_no')->value('value'))
        ->toBe(0)
        ->and(Patient::withTrashed()->count())->toBe(1);
});
