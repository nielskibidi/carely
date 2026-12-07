<?php

namespace App\Services;

use App\Exceptions\DuplicateNikException;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PatientService
{
    public function __construct(private readonly MedicalRecordNumberService $numbers) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws DuplicateNikException
     */
    public function create(array $data): Patient
    {
        return DB::transaction(function () use ($data): Patient {
            $nik = $this->nikFrom($data);

            if ($nik !== null && $this->findByNik($nik) !== null) {
                throw DuplicateNikException::forNik($nik);
            }

            $data['medical_record_no'] = $this->numbers->next();

            try {
                $patient = Patient::create($data);
            } catch (UniqueConstraintViolationException $exception) {
                // The sequence is protected by a row lock, so a unique failure
                // here means another request inserted the same NIK first.
                if ($nik !== null) {
                    throw DuplicateNikException::forNik($nik);
                }

                throw $exception;
            }

            // TODO(F-22): write the patient.created audit entry here once the
            // activity log model/table exists. Do not add a second logger.

            return $patient;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws DuplicateNikException
     */
    public function update(Patient $patient, array $data): Patient
    {
        return DB::transaction(function () use ($patient, $data): Patient {
            $locked = Patient::query()
                ->whereKey($patient->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $nik = $this->nikFrom($data);

            if ($nik !== null) {
                $duplicate = Patient::withTrashed()
                    ->where('nik', $nik)
                    ->whereKeyNot($locked->getKey())
                    ->exists();

                if ($duplicate) {
                    throw DuplicateNikException::forNik($nik);
                }
            }

            try {
                $locked->update($data);
            } catch (UniqueConstraintViolationException $exception) {
                if ($nik !== null) {
                    throw DuplicateNikException::forNik($nik);
                }

                throw $exception;
            }

            // TODO(F-22): write the patient.updated audit entry with the old
            // and new identity values once the activity log exists.

            return $locked->refresh();
        });
    }

    public function findByNik(string $nik): ?Patient
    {
        return Patient::withTrashed()->where('nik', $nik)->first();
    }

    /**
     * @param  array{search: string, birth_date: string|null, per_page: int, sort: string, direction: 'asc'|'desc'}  $filters
     * @return LengthAwarePaginator<int, Patient>
     */
    public function search(array $filters): LengthAwarePaginator
    {
        $search = $filters['search'];

        return Patient::query()
            ->when($search !== '', fn (Builder $builder): Builder => $builder
                ->where(fn (Builder $query): Builder => $query
                    ->where('full_name', 'like', $this->likePrefix($search))
                    ->orWhere('nik', 'like', $this->likePrefix($search))
                    ->orWhere('medical_record_no', 'like', '%'.$this->escapeLike($search).'%')))
            ->when($filters['birth_date'] !== null, fn (Builder $builder): Builder => $builder
                ->whereDate('birth_date', $filters['birth_date']))
            ->orderBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    /**
     * Check whether an update touches identity data that only holders of
     * patients.edit-identity may change.
     *
     * @param  array<string, mixed>  $data
     */
    public function identityIsChanged(Patient $patient, array $data): bool
    {
        $newNik = $this->nikFrom($data);
        $newName = is_string($data['full_name'] ?? null) ? $data['full_name'] : null;
        $newBirthDate = is_string($data['birth_date'] ?? null) && $data['birth_date'] !== ''
            ? Carbon::parse($data['birth_date'])->toDateString()
            : null;

        $nikChanged = $newNik !== $patient->nik
            && ! $this->canFillMissingIdentity($patient, 'nik');
        $nameChanged = $newName !== $patient->full_name;
        $birthDateChanged = $newBirthDate !== $patient->birth_date?->toDateString()
            && ! $this->canFillMissingIdentity($patient, 'birth_date');

        return $nikChanged || $nameChanged || $birthDateChanged;
    }

    /**
     * Identity fields that are still empty on an incomplete IGD record may be
     * filled in by any patient staff member, because no verified identity data
     * is being overwritten.
     */
    public function canFillMissingIdentity(Patient $patient, string $field): bool
    {
        return $patient->is_incomplete && $patient->getAttribute($field) === null;
    }

    /**
     * @return array<string, mixed>
     */
    public function listPayload(Patient $patient, bool $canViewFull): array
    {
        return [
            'id' => $patient->id,
            'medical_record_no' => $patient->medical_record_no,
            'nik' => $this->presentNik($patient->nik, $canViewFull),
            'full_name' => $patient->full_name,
            'birth_date' => $patient->birth_date?->toDateString(),
            'gender' => $patient->gender->value,
            'gender_label' => $patient->gender->label(),
            'phone' => $this->presentPhone($patient->phone, $canViewFull),
            'is_incomplete' => $patient->is_incomplete,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'medical_record_no' => $patient->medical_record_no,
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
            'birth_place' => $patient->birth_place,
            'birth_date' => $patient->birth_date?->toDateString(),
            'estimated_age' => $patient->estimated_age,
            'gender' => $patient->gender->value,
            'address' => $patient->address,
            'phone' => $patient->phone,
            'email' => $patient->email,
            'blood_type' => $patient->blood_type,
            'religion' => $patient->religion,
            'marital_status' => $patient->marital_status,
            'occupation' => $patient->occupation,
            'emergency_contact_name' => $patient->emergency_contact_name,
            'emergency_contact_phone' => $patient->emergency_contact_phone,
            'insurance_type' => $patient->insurance_type->value,
            'insurance_no' => $patient->insurance_no,
            'is_incomplete' => $patient->is_incomplete,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function nikFrom(array $data): ?string
    {
        $nik = $data['nik'] ?? null;

        return is_string($nik) && $nik !== '' ? $nik : null;
    }

    private function presentNik(?string $nik, bool $canViewFull): ?string
    {
        if ($nik === null || $canViewFull) {
            return $nik;
        }

        return $this->mask($nik, 4, 4);
    }

    private function presentPhone(?string $phone, bool $canViewFull): ?string
    {
        if ($phone === null || $canViewFull) {
            return $phone;
        }

        return $this->mask($phone, 4, 2);
    }

    private function mask(string $value, int $visibleStart, int $visibleEnd): string
    {
        $length = mb_strlen($value);

        if ($length <= $visibleStart + $visibleEnd) {
            return str_repeat('*', $length);
        }

        return Str::mask($value, '*', $visibleStart, -$visibleEnd);
    }

    private function likePrefix(string $value): string
    {
        return $this->escapeLike($value).'%';
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
