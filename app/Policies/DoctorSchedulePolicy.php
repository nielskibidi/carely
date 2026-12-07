<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\DoctorSchedule;
use App\Models\User;

final class DoctorSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function update(User $user, DoctorSchedule $schedule): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }

    public function delete(User $user, DoctorSchedule $schedule): bool
    {
        return $user->can(PermissionName::ManageMasterData->value);
    }
}
