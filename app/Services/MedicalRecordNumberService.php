<?php

namespace App\Services;

use App\Exceptions\MedicalRecordNumberExhaustedException;
use App\Models\Sequence;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Allocates the sequential six-digit medical record number.
 *
 * The sequence row is locked inside the caller's transaction, so parallel
 * registrations wait for each other instead of reading the same value. The
 * unique index on patients.medical_record_no is the final safety net.
 */
final class MedicalRecordNumberService
{
    public const SEQUENCE_NAME = 'medical_record_no';

    private const MAX_VALUE = 999999;

    /**
     * @throws MedicalRecordNumberExhaustedException
     */
    public function next(): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('A medical record number must be allocated inside a database transaction.');
        }

        DB::table('sequences')->insertOrIgnore([
            'name' => self::SEQUENCE_NAME,
            'value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = Sequence::query()
            ->where('name', self::SEQUENCE_NAME)
            ->lockForUpdate()
            ->firstOrFail();

        if ($sequence->value >= self::MAX_VALUE) {
            throw new MedicalRecordNumberExhaustedException;
        }

        $next = $sequence->value + 1;
        $sequence->forceFill(['value' => $next])->save();

        return str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
