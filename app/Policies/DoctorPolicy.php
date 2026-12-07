<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Doctor;
use App\Models\User;

final class DoctorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function update(User $user, Doctor $doctor): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function delete(User $user, Doctor $doctor): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }
}
