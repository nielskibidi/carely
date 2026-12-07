<?php

namespace App\Http\Requests\Admin;

use App\Models\DoctorSchedule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DoctorScheduleRequest extends FormRequest
{
    /**
     * Authorization is enforced by the controller through DoctorSchedulePolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['start_time', 'end_time'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && preg_match('/^\d{2}:\d{2}$/', trim($value)) === 1) {
                $this->merge([$field => trim($value).':00']);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var DoctorSchedule|null $schedule */
        $schedule = $this->route('schedule');

        $doctorId = (int) $this->input('doctor_id');
        $dayOfWeek = (int) $this->input('day_of_week');
        $keepsCurrentDoctor = $schedule !== null && $schedule->doctor_id === $doctorId;

        $doctorRules = [
            'required',
            'integer',
            $keepsCurrentDoctor
                ? Rule::exists('doctors', 'id')
                : Rule::exists('doctors', 'id')->where(
                    fn (Builder $query): Builder => $query
                        ->whereNull('deleted_at')
                        ->where('is_active', true),
                ),
        ];

        return [
            'doctor_id' => $doctorRules,
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'end_time' => [
                'required',
                'date_format:H:i:s',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $start = $this->input('start_time');

                    if (! is_string($start) || ! is_string($value)) {
                        return;
                    }

                    if (strtotime($value) <= strtotime($start)) {
                        $fail('Jam selesai harus setelah jam mulai.');
                    }
                },
            ],
            'quota' => ['required', 'integer', 'min:1', 'max:65535'],
            'slot_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'start_time' => [
                'required',
                'date_format:H:i:s',
                Rule::unique('doctor_schedules', 'start_time')
                    ->where(fn (Builder $query): Builder => $query
                        ->where('doctor_id', $doctorId)
                        ->where('day_of_week', $dayOfWeek))
                    ->ignore($schedule?->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'doctor_id.required' => 'Dokter wajib dipilih.',
            'doctor_id.integer' => 'Dokter tidak valid.',
            'doctor_id.exists' => 'Dokter tidak tersedia atau sudah nonaktif. Pilih dokter aktif lainnya.',
            'day_of_week.required' => 'Hari praktik wajib dipilih.',
            'day_of_week.integer' => 'Hari praktik tidak valid.',
            'day_of_week.between' => 'Hari praktik harus bernilai antara Senin dan Minggu.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid.',
            'start_time.unique' => 'Jadwal dokter pada hari dan jam mulai tersebut sudah ada.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai tidak valid.',
            'quota.required' => 'Kuota wajib diisi.',
            'quota.integer' => 'Kuota harus berupa angka.',
            'quota.min' => 'Kuota harus lebih dari 0.',
            'quota.max' => 'Kuota melebihi batas yang didukung.',
            'slot_minutes.required' => 'Durasi slot wajib diisi.',
            'slot_minutes.integer' => 'Durasi slot harus berupa angka.',
            'slot_minutes.min' => 'Durasi slot harus lebih dari 0 menit.',
            'slot_minutes.max' => 'Durasi slot maksimal 1440 menit.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'doctor_id' => 'dokter',
            'day_of_week' => 'hari praktik',
            'start_time' => 'jam mulai',
            'end_time' => 'jam selesai',
            'quota' => 'kuota',
            'slot_minutes' => 'durasi slot',
        ];
    }
}
