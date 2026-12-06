<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Development password shared by the sample accounts.
     *
     * Never use these credentials outside local development.
     */
    public const DEVELOPMENT_PASSWORD = 'password';

    /**
     * Seed one sample account per role. Safe to run multiple times.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $accounts = [
            [
                'role' => RoleName::Admin,
                'name' => 'Administrator Carely',
                'email' => 'admin@carely.test',
            ],
            [
                'role' => RoleName::Registrar,
                'name' => 'Petugas Pendaftaran',
                'email' => 'registrar@carely.test',
            ],
            [
                'role' => RoleName::Nurse,
                'name' => 'Perawat Klinik',
                'email' => 'nurse@carely.test',
            ],
            [
                'role' => RoleName::Management,
                'name' => 'Manajemen Rumah Sakit',
                'email' => 'management@carely.test',
            ],
            [
                'role' => RoleName::Patient,
                'name' => 'Pasien Contoh',
                'email' => 'patient@carely.test',
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => self::DEVELOPMENT_PASSWORD,
                ],
            );

            $user->syncRoles([$account['role']->value]);
        }
    }
}
