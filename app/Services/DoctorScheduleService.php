<?php

namespace App\Services;

use App\Models\DoctorSchedule;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

final class DoctorScheduleService
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): DoctorSchedule
    {
        try {
            return DoctorSchedule::create($data);
        } catch (QueryException $exception) {
            $this->throwWhenSlotAlreadyExists($exception);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(DoctorSchedule $schedule, array $data): DoctorSchedule
    {
        try {
            $schedule->update($data);
        } catch (QueryException $exception) {
            $this->throwWhenSlotAlreadyExists($exception);
        }

        return $schedule->refresh();
    }

    /**
     * TODO(open-question): block deletion when registrations reference this
     * schedule. The registrations module does not exist yet, so the current
     * stage uses a hard delete.
     */
    public function delete(DoctorSchedule $schedule): void
    {
        $schedule->delete();
    }

    /**
     * Turn a database unique violation into a field error. The FormRequest
     * already checks this, but two simultaneous requests can still race.
     *
     * @throws ValidationException
     */
    private function throwWhenSlotAlreadyExists(QueryException $exception): never
    {
        $isUniqueViolation = $exception->getCode() === '23000'
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');

        if (! $isUniqueViolation) {
            throw $exception;
        }

        throw ValidationException::withMessages([
            'start_time' => 'Jadwal dokter pada hari dan jam mulai tersebut sudah ada.',
        ]);
    }
}
