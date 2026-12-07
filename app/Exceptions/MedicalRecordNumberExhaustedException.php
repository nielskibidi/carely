<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The six-digit medical record number format can only hold 999999 values.
 */
final class MedicalRecordNumberExhaustedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Nomor rekam medis sudah mencapai batas maksimum. Hubungi administrator.');
    }
}
