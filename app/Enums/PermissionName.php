<?php

namespace App\Enums;

enum PermissionName: string
{
    case ViewFullPatient = 'patients.view-full';

    case EditPatientIdentity = 'patients.edit-identity';

    case ManageMasterData = 'master-data.manage';
}
