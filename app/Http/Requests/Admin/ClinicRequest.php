<?php

namespace App\Http\Requests\Admin;

use App\Models\Clinic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClinicRequest extends FormRequest
{
    /**
     * Authorization is enforced by the controller through ClinicPolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Clinic|null $clinic */
        $clinic = $this->route('clinic');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('clinics', 'code')->ignore($clinic?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode poli wajib diisi.',
            'code.unique' => 'Kode poli sudah digunakan.',
            'code.max' => 'Kode poli maksimal 20 karakter.',
            'name.required' => 'Nama poli wajib diisi.',
            'name.max' => 'Nama poli maksimal 100 karakter.',
            'is_active.required' => 'Status poli wajib dipilih.',
            'is_active.boolean' => 'Status poli tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode poli',
            'name' => 'nama poli',
            'is_active' => 'status poli',
        ];
    }
}
