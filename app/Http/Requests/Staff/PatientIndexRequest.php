<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;

class PatientIndexRequest extends FormRequest
{
    /**
     * Authorization is enforced by the controller through PatientPolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50'],
            'sort' => ['nullable', 'in:full_name,medical_record_no,birth_date,created_at'],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata pencarian maksimal 100 karakter.',
            'birth_date.date_format' => 'Format tanggal lahir tidak valid.',
            'per_page.in' => 'Jumlah data per halaman harus 10, 25, atau 50.',
            'sort.in' => 'Kolom pengurutan pasien tidak valid.',
            'direction.in' => 'Arah pengurutan tidak valid.',
        ];
    }
}
