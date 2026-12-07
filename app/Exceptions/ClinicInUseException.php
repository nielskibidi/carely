<?php

namespace App\Exceptions;

use App\Models\Clinic;
use RuntimeException;

/**
 * Thrown when a clinic still has doctors and therefore must be deactivated
 * instead of removed. Clinics are soft deleted, but keeping their doctors
 * linked to a hidden clinic would make the doctor data inconsistent.
 */
final class ClinicInUseException extends RuntimeException
{
    public static function forClinic(Clinic $clinic): self
    {
        return new self(
            "Poli {$clinic->name} masih digunakan oleh dokter. Nonaktifkan poli ini sebagai gantinya.",
        );
    }
}
