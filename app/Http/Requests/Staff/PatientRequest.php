<?php

namespace App\Http\Requests\Staff;

use App\Enums\Gender;
use App\Enums\InsuranceType;
use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates both creating and updating a patient.
 *
 * Emergency (IGD) records only need a name and gender. The remaining identity
 * and contact fields become required once the record is marked complete.
 */
class PatientRequest extends FormRequest
{
    /**
     * Authorization is enforced by the controller through PatientPolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        /** @var Patient|null $patient */
        $patient = $this->route('patient');
        $isIncomplete = $this->boolean('is_incomplete');

        // A completed record must not be reverted to incomplete, so the
        // database can never lose data that was already verified.
        if ($patient !== null && ! $patient->is_incomplete) {
            $isIncomplete = false;
        }

        $insuranceType = $this->nullableString('insurance_type');

        $this->merge([
            'nik' => $this->nullableString('nik'),
            'full_name' => $this->cleanName('full_name'),
            'birth_place' => $this->nullableString('birth_place'),
            'birth_date' => $this->nullableString('birth_date'),
            'estimated_age' => $this->nullableString('estimated_age'),
            'gender' => $this->nullableString('gender'),
            'address' => $this->nullableString('address'),
            'phone' => $this->nullableString('phone'),
            'email' => $this->nullableString('email'),
            'blood_type' => $this->nullableString('blood_type'),
            'religion' => $this->nullableString('religion'),
            'marital_status' => $this->nullableString('marital_status'),
            'occupation' => $this->nullableString('occupation'),
            'emergency_contact_name' => $this->nullableString('emergency_contact_name'),
            'emergency_contact_phone' => $this->nullableString('emergency_contact_phone'),
            'insurance_type' => $insuranceType ?? InsuranceType::None->value,
            'insurance_no' => $insuranceType === InsuranceType::None->value ? null : $this->nullableString('insurance_no'),
            'is_incomplete' => $isIncomplete,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Patient|null $patient */
        $patient = $this->route('patient');
        $isIncomplete = $this->boolean('is_incomplete');

        return [
            'nik' => [
                $isIncomplete ? 'nullable' : 'required',
                'digits:16',
                Rule::unique('patients', 'nik')->ignore($patient?->id),
            ],
            'full_name' => ['required', 'string', 'max:120'],
            'birth_place' => [$isIncomplete ? 'nullable' : 'required', 'string', 'max:100'],
            'birth_date' => [
                $isIncomplete ? 'nullable' : 'required',
                'date',
                'before_or_equal:today',
                'after:1900-01-01',
            ],
            'estimated_age' => [
                'nullable',
                'integer',
                'min:0',
                'max:120',
                Rule::requiredIf($isIncomplete && blank($this->input('birth_date'))),
            ],
            'gender' => ['required', Rule::enum(Gender::class)],
            'address' => [$isIncomplete ? 'nullable' : 'required', 'string', 'max:500'],
            'phone' => [$isIncomplete ? 'nullable' : 'required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'blood_type' => ['nullable', 'in:A,B,AB,O'],
            'religion' => ['nullable', 'string', 'max:50'],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'emergency_contact_name' => ['nullable', 'string', 'max:100'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'insurance_type' => ['required', Rule::enum(InsuranceType::class)],
            'insurance_no' => [
                'nullable',
                'string',
                'max:30',
                'required_if:insurance_type,bpjs,insurance',
                'regex:/^[0-9]+$/',
            ],
            'is_incomplete' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi untuk data pasien lengkap.',
            'nik.digits' => 'NIK harus tepat 16 angka.',
            'nik.unique' => 'NIK ini sudah terdaftar. Silakan gunakan data pasien yang sudah ada.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.max' => 'Nama lengkap maksimal 120 karakter.',
            'birth_place.required' => 'Tempat lahir wajib diisi untuk data pasien lengkap.',
            'birth_place.max' => 'Tempat lahir maksimal 100 karakter.',
            'birth_date.required' => 'Tanggal lahir wajib diisi untuk data pasien lengkap.',
            'birth_date.date' => 'Tanggal lahir tidak valid.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
            'birth_date.after' => 'Tanggal lahir tidak valid.',
            'estimated_age.required' => 'Perkiraan usia wajib diisi bila tanggal lahir belum diketahui.',
            'estimated_age.integer' => 'Perkiraan usia harus berupa angka.',
            'estimated_age.min' => 'Perkiraan usia minimal 0 tahun.',
            'estimated_age.max' => 'Perkiraan usia maksimal 120 tahun.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.enum' => 'Jenis kelamin tidak valid.',
            'address.required' => 'Alamat wajib diisi untuk data pasien lengkap.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi untuk data pasien lengkap.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'blood_type.in' => 'Golongan darah tidak valid.',
            'religion.max' => 'Agama maksimal 50 karakter.',
            'marital_status.max' => 'Status pernikahan maksimal 30 karakter.',
            'occupation.max' => 'Pekerjaan maksimal 100 karakter.',
            'emergency_contact_name.max' => 'Nama kontak darurat maksimal 100 karakter.',
            'emergency_contact_phone.max' => 'Nomor kontak darurat maksimal 20 karakter.',
            'insurance_type.required' => 'Jenis pembayaran wajib dipilih.',
            'insurance_type.enum' => 'Jenis pembayaran tidak valid.',
            'insurance_no.required_if' => 'Nomor kartu wajib diisi untuk BPJS atau asuransi.',
            'insurance_no.regex' => 'Nomor kartu hanya boleh berisi angka.',
            'insurance_no.max' => 'Nomor kartu maksimal 30 karakter.',
            'is_incomplete.required' => 'Status kelengkapan data wajib diisi.',
            'is_incomplete.boolean' => 'Status kelengkapan data tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'full_name' => 'nama lengkap',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'estimated_age' => 'perkiraan usia',
            'gender' => 'jenis kelamin',
            'address' => 'alamat',
            'phone' => 'nomor telepon',
            'email' => 'email',
            'blood_type' => 'golongan darah',
            'religion' => 'agama',
            'marital_status' => 'status pernikahan',
            'occupation' => 'pekerjaan',
            'emergency_contact_name' => 'nama kontak darurat',
            'emergency_contact_phone' => 'nomor kontak darurat',
            'insurance_type' => 'jenis pembayaran',
            'insurance_no' => 'nomor kartu',
            'is_incomplete' => 'status kelengkapan data',
        ];
    }

    private function nullableString(string $key): ?string
    {
        $value = $this->input($key);

        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function cleanName(string $key): ?string
    {
        $value = $this->nullableString($key);

        return $value === null ? null : (string) preg_replace('/\s+/', ' ', $value);
    }
}
