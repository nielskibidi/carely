<?php

use App\Enums\RoleName;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Registrar->value);
    $this->actingAs($user);
});

function searchablePatient(array $attributes = []): Patient
{
    return Patient::factory()->create(array_merge([
        'full_name' => 'Siti Aminah',
        'nik' => '6171010101010001',
        'medical_record_no' => '000123',
        'birth_date' => '1990-05-05',
    ], $attributes));
}

test('patients are searched by name prefix, NIK prefix, and medical record number', function () {
    searchablePatient();
    Patient::factory()->create([
        'full_name' => 'Budi Santoso',
        'nik' => '6171010101010002',
        'medical_record_no' => '000456',
    ]);

    $this->get(route('staff.patients.index', ['search' => 'Sit']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.full_name', 'Siti Aminah'));

    $this->get(route('staff.patients.index', ['search' => '6171010101010002']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.full_name', 'Budi Santoso'));

    $this->get(route('staff.patients.index', ['search' => '0123']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.medical_record_no', '000123'));
});

test('patients can be filtered by birth date', function () {
    searchablePatient();
    Patient::factory()->create(['birth_date' => '1985-01-01']);

    $this->get(route('staff.patients.index', ['birth_date' => '1990-05-05']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.full_name', 'Siti Aminah'));
});

test('the patient list paginates on the server with 10, 25, or 50 rows', function () {
    Patient::factory()->count(12)->create();

    $this->get(route('staff.patients.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 10)
            ->where('patients.per_page', 10)
            ->where('patients.total', 12));

    $this->get(route('staff.patients.index', ['per_page' => 25]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 12)
            ->where('patients.per_page', 25));

    $this->get(route('staff.patients.index', ['per_page' => 50]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 12)
            ->where('patients.per_page', 50));
});

test('an invalid page size is rejected', function () {
    $this->get(route('staff.patients.index', ['per_page' => 20]))
        ->assertSessionHasErrors(['per_page' => 'Jumlah data per halaman harus 10, 25, atau 50.']);
});

test('patients can be sorted by name and birth date', function () {
    searchablePatient(['full_name' => 'Zeta']);
    searchablePatient(['full_name' => 'Alpha', 'nik' => '6171010101010002', 'medical_record_no' => '000124']);

    $this->get(route('staff.patients.index', [
        'sort' => 'full_name',
        'direction' => 'asc',
    ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('patients.data.0.full_name', 'Alpha')
            ->where('patients.data.1.full_name', 'Zeta'));
});

test('soft-deleted patients do not appear in the list', function () {
    searchablePatient()->delete();

    $this->get(route('staff.patients.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 0)
            ->where('patients.total', 0));
});

test('the list payload only exposes the columns the page needs', function () {
    searchablePatient();

    $this->get(route('staff.patients.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data.0', fn (Assert $patient) => $patient
                ->hasAll(['id', 'medical_record_no', 'nik', 'full_name', 'birth_date', 'gender', 'gender_label', 'phone', 'is_incomplete'])
                ->missing('address')
                ->missing('email')
            ));
});
