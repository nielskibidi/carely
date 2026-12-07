<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Clinic;
use App\Models\User;

final class ClinicPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function update(User $user, Clinic $clinic): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function delete(User $user, Clinic $clinic): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }
}
