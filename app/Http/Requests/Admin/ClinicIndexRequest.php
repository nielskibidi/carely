<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ClinicIndexRequest extends FormRequest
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
            'status' => ['nullable', 'in:active,inactive,all'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50'],
            'sort' => ['nullable', 'in:code,name,is_active'],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Filter status poli tidak valid.',
            'per_page.in' => 'Jumlah data per halaman harus 10, 25, atau 50.',
            'sort.in' => 'Kolom pengurutan poli tidak valid.',
            'direction.in' => 'Arah pengurutan tidak valid.',
        ];
    }
}
