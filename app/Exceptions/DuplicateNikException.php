<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a NIK already belongs to another patient, including a
 * soft-deleted one. The controller turns this into an Indonesian field error.
 */
final class DuplicateNikException extends RuntimeException
{
    public static function forNik(string $nik): self
    {
        return new self('NIK ini sudah terdaftar. Silakan gunakan data pasien yang sudah ada.');
    }
}
