<?php

namespace App\Http\Requests\Admin;

use App\Models\Doctor;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DoctorRequest extends FormRequest
{
    /**
     * Authorization is enforced by the controller through DoctorPolicy.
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
            'specialty' => trim((string) $this->input('specialty')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Doctor|null $doctor */
        $doctor = $this->route('doctor');

        $clinicId = (int) $this->input('clinic_id');
        $keepsCurrentClinic = $doctor !== null && $doctor->clinic_id === $clinicId;

        $clinicRules = [
            'required',
            'integer',
            $keepsCurrentClinic
                ? Rule::exists('clinics', 'id')
                : Rule::exists('clinics', 'id')->where(
                    fn (Builder $query): Builder => $query
                        ->whereNull('deleted_at')
                        ->where('is_active', true),
                ),
        ];

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('doctors', 'code')->ignore($doctor?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'specialty' => ['required', 'string', 'max:100'],
            'clinic_id' => $clinicRules,
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode dokter wajib diisi.',
            'code.unique' => 'Kode dokter sudah digunakan.',
            'code.max' => 'Kode dokter maksimal 20 karakter.',
            'name.required' => 'Nama dokter wajib diisi.',
            'name.max' => 'Nama dokter maksimal 100 karakter.',
            'specialty.required' => 'Spesialisasi wajib diisi.',
            'specialty.max' => 'Spesialisasi maksimal 100 karakter.',
            'clinic_id.required' => 'Poli wajib dipilih.',
            'clinic_id.integer' => 'Poli tidak valid.',
            'clinic_id.exists' => 'Poli tidak tersedia atau sudah nonaktif. Pilih poli aktif lainnya.',
            'is_active.required' => 'Status dokter wajib dipilih.',
            'is_active.boolean' => 'Status dokter tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode dokter',
            'name' => 'nama dokter',
            'specialty' => 'spesialisasi',
            'clinic_id' => 'poli',
            'is_active' => 'status dokter',
        ];
    }
}
