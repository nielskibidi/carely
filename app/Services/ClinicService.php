<?php

namespace App\Services;

use App\Exceptions\ClinicInUseException;
use App\Models\Clinic;
use App\Models\Doctor;

final class ClinicService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Clinic
    {
        return Clinic::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Clinic $clinic, array $data): Clinic
    {
        $clinic->update($data);

        return $clinic->refresh();
    }

    /**
     * Soft delete a clinic only when no doctor, including a soft-deleted one,
     * still references it. Otherwise the clinic must be deactivated.
     *
     * @throws ClinicInUseException
     */
    public function delete(Clinic $clinic): void
    {
        if (Doctor::withTrashed()->where('clinic_id', $clinic->id)->exists()) {
            throw ClinicInUseException::forClinic($clinic);
        }

        $clinic->delete();
    }
}
