<?php

namespace App\Services;

use App\Models\Doctor;

final class DoctorService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Doctor
    {
        return Doctor::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Doctor $doctor, array $data): Doctor
    {
        $doctor->update($data);

        return $doctor->refresh();
    }

    /**
     * Soft delete the doctor without touching the related schedules.
     *
     * Schedules keep their foreign key so the medical history and the doctor's
     * practice pattern are never silently removed.
     */
    public function delete(Doctor $doctor): void
    {
        $doctor->delete();
    }
}
