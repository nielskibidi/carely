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
});

function patientStaffUser(RoleName $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function patientPayload(array $overrides = []): array
{
    return array_merge([
        'nik' => '6171010101010001',
        'full_name' => 'Siti Aminah',
        'birth_place' => 'Pontianak',
        'birth_date' => '1990-05-05',
        'estimated_age' => null,
        'gender' => 'female',
        'address' => 'Jl. Merdeka No. 1',
        'phone' => '081234567890',
        'email' => 'siti@example.test',
        'blood_type' => 'O',
        'religion' => 'Islam',
        'marital_status' => 'Menikah',
        'occupation' => 'Guru',
        'emergency_contact_name' => 'Ahmad',
        'emergency_contact_phone' => '081298765432',
        'insurance_type' => 'none',
        'insurance_no' => null,
        'is_incomplete' => false,
    ], $overrides);
}

function completePatientRecord(): Patient
{
    return Patient::factory()->create([
        'nik' => '6171010101010001',
        'full_name' => 'Siti Aminah',
        'birth_place' => 'Pontianak',
        'birth_date' => '1990-05-05',
        'gender' => 'female',
        'address' => 'Jl. Merdeka No. 1',
        'phone' => '081234567890',
        'email' => 'siti@example.test',
        'blood_type' => 'O',
        'religion' => 'Islam',
        'marital_status' => 'Menikah',
        'occupation' => 'Guru',
        'emergency_contact_name' => 'Ahmad',
        'emergency_contact_phone' => '081298765432',
        'insurance_type' => 'none',
        'insurance_no' => null,
        'is_incomplete' => false,
    ]);
}

test('a registrar can create a complete patient and a medical record number is generated', function () {
    $response = $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload());

    $response->assertRedirect(route('staff.patients.index'));
    $response->assertSessionHas('inertia.flash_data', fn (array $flash): bool => ($flash['toast']['type'] ?? null) === 'success');

    $this->assertDatabaseHas('patients', [
        'medical_record_no' => '000001',
        'nik' => '6171010101010001',
        'full_name' => 'Siti Aminah',
        'is_incomplete' => false,
    ]);
});

test('a registrar can create an incomplete IGD patient with minimal data', function () {
    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload([
            'nik' => '',
            'birth_place' => '',
            'birth_date' => '',
            'estimated_age' => 45,
            'address' => '',
            'phone' => '',
            'email' => '',
            'blood_type' => '',
            'religion' => '',
            'marital_status' => '',
            'occupation' => '',
            'emergency_contact_name' => '',
            'emergency_contact_phone' => '',
            'is_incomplete' => true,
        ]))
        ->assertRedirect(route('staff.patients.index'));

    $this->assertDatabaseHas('patients', [
        'full_name' => 'Siti Aminah',
        'nik' => null,
        'birth_date' => null,
        'estimated_age' => 45,
        'is_incomplete' => true,
    ]);
});

test('incomplete patients still require a name and gender in Indonesian', function () {
    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload([
            'full_name' => '',
            'gender' => '',
            'nik' => '',
            'is_incomplete' => true,
        ]))
        ->assertSessionHasErrors([
            'full_name' => 'Nama lengkap wajib diisi.',
            'gender' => 'Jenis kelamin wajib dipilih.',
        ]);
});

test('an incomplete patient needs an estimated age when the birth date is unknown', function () {
    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload([
            'nik' => '',
            'birth_date' => '',
            'estimated_age' => '',
            'is_incomplete' => true,
        ]))
        ->assertSessionHasErrors([
            'estimated_age' => 'Perkiraan usia wajib diisi bila tanggal lahir belum diketahui.',
        ]);
});

test('a complete patient requires the identity and contact fields', function () {
    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload([
            'nik' => '',
            'birth_place' => '',
            'birth_date' => '',
            'address' => '',
            'phone' => '',
        ]))
        ->assertSessionHasErrors([
            'nik' => 'NIK wajib diisi untuk data pasien lengkap.',
            'birth_place' => 'Tempat lahir wajib diisi untuk data pasien lengkap.',
            'birth_date' => 'Tanggal lahir wajib diisi untuk data pasien lengkap.',
            'address' => 'Alamat wajib diisi untuk data pasien lengkap.',
            'phone' => 'Nomor telepon wajib diisi untuk data pasien lengkap.',
        ]);
});

test('NIK must be exactly sixteen digits', function (string $nik) {
    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload(['nik' => $nik]))
        ->assertSessionHasErrors(['nik' => 'NIK harus tepat 16 angka.']);
})->with([
    'too short' => '123456789012345',
    'too long' => '12345678901234567',
    'contains letters' => '6171ABCD01010001',
]);

test('a duplicate NIK is rejected with the DESIGN message', function () {
    Patient::factory()->create(['nik' => '6171010101010001']);

    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload())
        ->assertSessionHasErrors([
            'nik' => 'NIK ini sudah terdaftar. Silakan gunakan data pasien yang sudah ada.',
        ]);
});

test('a NIK belonging to a soft-deleted patient is still rejected', function () {
    $patient = Patient::factory()->create(['nik' => '6171010101010001']);
    $patient->delete();

    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload())
        ->assertSessionHasErrors([
            'nik' => 'NIK ini sudah terdaftar. Silakan gunakan data pasien yang sudah ada.',
        ]);
});

test('a registrar cannot change NIK, name, or birth date', function () {
    $patient = completePatientRecord();

    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->put(route('staff.patients.update', $patient), patientPayload([
            'nik' => '6171010101019999',
            'full_name' => 'Nama Berubah',
            'birth_date' => '1991-01-01',
        ]))
        ->assertForbidden();

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'nik' => '6171010101010001',
        'full_name' => 'Siti Aminah',
    ]);
});

test('a registrar can edit non-identity fields', function () {
    $patient = completePatientRecord();

    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->put(route('staff.patients.update', $patient), patientPayload([
            'phone' => '081200000000',
            'address' => 'Jl. Baru No. 2',
        ]))
        ->assertRedirect(route('staff.patients.index'));

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'phone' => '081200000000',
        'address' => 'Jl. Baru No. 2',
    ]);
});

test('an admin can change identity fields', function () {
    $patient = completePatientRecord();

    $this->actingAs(patientStaffUser(RoleName::Admin))
        ->put(route('staff.patients.update', $patient), patientPayload([
            'nik' => '6171010101019999',
            'full_name' => 'Nama Berubah',
            'birth_date' => '1991-01-01',
        ]))
        ->assertRedirect(route('staff.patients.index'));

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'nik' => '6171010101019999',
        'full_name' => 'Nama Berubah',
    ]);
});

test('keeping your own NIK while editing is allowed', function () {
    $patient = completePatientRecord();

    $this->actingAs(patientStaffUser(RoleName::Admin))
        ->put(route('staff.patients.update', $patient), patientPayload([
            'phone' => '081211111111',
        ]))
        ->assertRedirect(route('staff.patients.index'));

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'nik' => '6171010101010001',
    ]);
});

test('using another patient NIK while editing is rejected', function () {
    $patient = completePatientRecord();
    Patient::factory()->create(['nik' => '6171010101010002']);

    $this->actingAs(patientStaffUser(RoleName::Admin))
        ->put(route('staff.patients.update', $patient), patientPayload([
            'nik' => '6171010101010002',
        ]))
        ->assertSessionHasErrors([
            'nik' => 'NIK ini sudah terdaftar. Silakan gunakan data pasien yang sudah ada.',
        ]);
});

test('completing an IGD record clears the incomplete flag', function () {
    $patient = Patient::factory()->incomplete()->create([
        'full_name' => 'Siti Aminah',
        'gender' => 'female',
    ]);

    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->put(route('staff.patients.update', $patient), patientPayload())
        ->assertRedirect(route('staff.patients.index'));

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'is_incomplete' => false,
        'nik' => '6171010101010001',
    ]);
});

test('a completed record cannot be marked incomplete again', function () {
    $patient = completePatientRecord();

    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->put(route('staff.patients.update', $patient), patientPayload([
            'is_incomplete' => true,
        ]))
        ->assertRedirect(route('staff.patients.index'));

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'is_incomplete' => false,
    ]);
});

test('BPJS and insurance require a numeric card number', function () {
    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload([
            'insurance_type' => 'bpjs',
            'insurance_no' => '',
        ]))
        ->assertSessionHasErrors([
            'insurance_no' => 'Nomor kartu wajib diisi untuk BPJS atau asuransi.',
        ]);

    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload([
            'insurance_type' => 'bpjs',
            'insurance_no' => 'ABC123',
        ]))
        ->assertSessionHasErrors([
            'insurance_no' => 'Nomor kartu hanya boleh berisi angka.',
        ]);
});

test('a patient with valid BPJS data is stored', function () {
    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload([
            'insurance_type' => 'bpjs',
            'insurance_no' => '0001234567890',
        ]))
        ->assertRedirect(route('staff.patients.index'));

    $this->assertDatabaseHas('patients', [
        'insurance_type' => 'bpjs',
        'insurance_no' => '0001234567890',
    ]);
});

test('invalid dates and email are rejected in Indonesian', function () {
    $this->actingAs(patientStaffUser(RoleName::Registrar))
        ->post(route('staff.patients.store'), patientPayload([
            'birth_date' => '2999-01-01',
            'email' => 'bukan-email',
        ]))
        ->assertSessionHasErrors([
            'birth_date' => 'Tanggal lahir tidak boleh melewati hari ini.',
            'email' => 'Format email tidak valid.',
        ]);
});

test('the edit page exposes the identity lock for registrars', function (RoleName $role, bool $canEditIdentity) {
    $patient = completePatientRecord();

    $this->actingAs(patientStaffUser($role))
        ->get(route('staff.patients.edit', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('staff/patients/Edit')
            ->where('canEditIdentity', $canEditIdentity)
            ->where('patient.medical_record_no', $patient->medical_record_no)
        );
})->with([
    'registrar' => [RoleName::Registrar, false],
    'admin' => [RoleName::Admin, true],
]);
