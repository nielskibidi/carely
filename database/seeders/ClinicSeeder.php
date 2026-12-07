<?php

namespace Database\Seeders;

use App\Models\Clinic;
use Illuminate\Database\Seeder;

class ClinicSeeder extends Seeder
{
    /**
     * Sample clinics for local development and testing. All data is fictional.
     *
     * Codes are stable identifiers, so re-running the seeder never duplicates rows
     * and never overwrites a clinic that staff have edited by hand.
     *
     * @var array<int, array{code: string, name: string, is_active: bool}>
     */
    private const CLINICS = [
        ['code' => 'CLN-001', 'name' => 'Poli Umum', 'is_active' => true],
        ['code' => 'CLN-002', 'name' => 'Poli Gigi', 'is_active' => true],
        ['code' => 'CLN-003', 'name' => 'Poli Anak', 'is_active' => true],
        ['code' => 'CLN-004', 'name' => 'Poli Penyakit Dalam', 'is_active' => true],
        ['code' => 'CLN-005', 'name' => 'Poli Mata', 'is_active' => true],
        ['code' => 'CLN-006', 'name' => 'Poli Kulit dan Kelamin', 'is_active' => true],
        ['code' => 'CLN-007', 'name' => 'Poli Saraf', 'is_active' => false],
    ];

    /**
     * Seed sample clinics. Safe to run multiple times.
     */
    public function run(): void
    {
        foreach (self::CLINICS as $clinic) {
            Clinic::withTrashed()->firstOrCreate(
                ['code' => $clinic['code']],
                [
                    'name' => $clinic['name'],
                    'is_active' => $clinic['is_active'],
                ],
            );
        }
    }
}
