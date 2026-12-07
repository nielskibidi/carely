<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Patient;
use App\Models\User;

/**
 * Counter staff (registrar) and admins manage patient records.
 *
 * Only holders of patients.edit-identity may change the NIK, full name, or
 * birth date. Masking of NIK and phone is driven by patients.view-full.
 */
final class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isPatientStaff($user);
    }

    public function view(User $user, Patient $patient): bool
    {
        return $this->isPatientStaff($user);
    }

    public function create(User $user): bool
    {
        return $this->isPatientStaff($user);
    }

    public function update(User $user, Patient $patient): bool
    {
        return $this->isPatientStaff($user);
    }

    public function updateIdentity(User $user, Patient $patient): bool
    {
        return $user->can(PermissionName::EditPatientIdentity->value);
    }

    private function isPatientStaff(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::Registrar->value,
            RoleName::Admin->value,
        ]);
    }
}
