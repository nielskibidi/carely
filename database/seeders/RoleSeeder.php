<?php

namespace Database\Seeders;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Seed the five Carely roles and their permissions. Safe to run multiple times.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RoleName::cases() as $roleName) {
            $role = Role::findOrCreate($roleName->value, 'web');

            $role->syncPermissions(
                array_map(
                    static fn (PermissionName $permission): string => $permission->value,
                    $roleName->permissions(),
                ),
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
