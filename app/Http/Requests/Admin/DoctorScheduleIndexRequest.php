<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DoctorScheduleIndexRequest extends FormRequest
{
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
            'doctor' => ['nullable', 'integer', 'exists:doctors,id'],
            'clinic' => ['nullable', 'integer', 'exists:clinics,id'],
            'day' => ['nullable', 'integer', 'between:1,7'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50'],
            'sort' => ['nullable', 'in:day_of_week,start_time,quota'],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'doctor.exists' => 'Filter dokter tidak valid.',
            'clinic.exists' => 'Filter poli tidak valid.',
            'day.between' => 'Filter hari harus bernilai antara Senin dan Minggu.',
            'per_page.in' => 'Jumlah data per halaman harus 10, 25, atau 50.',
            'sort.in' => 'Kolom pengurutan jadwal tidak valid.',
            'direction.in' => 'Arah pengurutan tidak valid.',
        ];
    }
}
