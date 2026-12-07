<?php

namespace App\Enums;

/**
 * The five Carely roles and the permissions each one receives.
 *
 * @see ARCHITECTURE.md section 13 (Authorization)
 */
enum RoleName: string
{
    case Patient = 'patient';

    case Registrar = 'registrar';

    case Nurse = 'nurse';

    case Admin = 'admin';

    case Management = 'management';

    /**
     * Permissions granted to the role. Roles that are not listed intentionally
     * receive nothing, so every extra permission must be a deliberate change.
     *
     * @return array<int, PermissionName>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => [
                PermissionName::ViewFullPatient,
                PermissionName::EditPatientIdentity,
                PermissionName::ManageMasterData,
            ],
            self::Registrar => [
                PermissionName::ViewFullPatient,
            ],
            self::Patient, self::Nurse, self::Management => [],
        };
    }
}
