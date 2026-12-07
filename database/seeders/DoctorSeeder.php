<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Doctor;
use Illuminate\Database\Seeder;
use RuntimeException;

class DoctorSeeder extends Seeder
{
    /**
     * Sample doctors for local development and testing. All names are fictional.
     *
     * Each doctor references a clinic through its stable clinic code. Codes are
     * stable identifiers, so re-running the seeder never duplicates rows and never
     * overwrites a doctor that staff have edited by hand.
     *
     * @var array<int, array{code: string, name: string, specialty: string, clinic_code: string, is_active: bool}>
     */
    private const DOCTORS = [
        [
            'code' => 'DR-001',
            'name' => 'dr. Aditya Permana',
            'specialty' => 'Dokter Umum',
            'clinic_code' => 'CLN-001',
            'is_active' => true,
        ],
        [
            'code' => 'DR-002',
            'name' => 'drg. Nadia Salsabila',
            'specialty' => 'Dokter Gigi',
            'clinic_code' => 'CLN-002',
            'is_active' => true,
        ],
        [
            'code' => 'DR-003',
            'name' => 'dr. Kirana Maharani, Sp.A',
            'specialty' => 'Spesialis Anak',
            'clinic_code' => 'CLN-003',
            'is_active' => true,
        ],
        [
            'code' => 'DR-004',
            'name' => 'dr. Bagas Wicaksono, Sp.PD',
            'specialty' => 'Spesialis Penyakit Dalam',
            'clinic_code' => 'CLN-004',
            'is_active' => true,
        ],
        [
            'code' => 'DR-005',
            'name' => 'dr. Laras Ayuningtyas, Sp.M',
            'specialty' => 'Spesialis Mata',
            'clinic_code' => 'CLN-005',
            'is_active' => true,
        ],
        [
            'code' => 'DR-006',
            'name' => 'dr. Dimas Ardiansyah, Sp.KK',
            'specialty' => 'Spesialis Kulit dan Kelamin',
            'clinic_code' => 'CLN-006',
            'is_active' => true,
        ],
        [
            'code' => 'DR-007',
            'name' => 'dr. Salsabila Putri',
            'specialty' => 'Dokter Umum',
            'clinic_code' => 'CLN-001',
            'is_active' => true,
        ],
        [
            'code' => 'DR-008',
            'name' => 'dr. Raden Prakoso, Sp.S',
            'specialty' => 'Spesialis Saraf',
            'clinic_code' => 'CLN-007',
            'is_active' => false,
        ],
    ];

    /**
     * Seed sample doctors. Safe to run multiple times.
     *
     * Run ClinicSeeder first so every clinic code can be resolved.
     */
    public function run(): void
    {
        $clinicIds = Clinic::withTrashed()
            ->whereIn('code', array_column(self::DOCTORS, 'clinic_code'))
            ->pluck('id', 'code');

        foreach (self::DOCTORS as $doctor) {
            $clinicId = $clinicIds[$doctor['clinic_code']] ?? null;

            if ($clinicId === null) {
                throw new RuntimeException(
                    "Clinic [{$doctor['clinic_code']}] is missing. Run ClinicSeeder before DoctorSeeder.",
                );
            }

            Doctor::withTrashed()->firstOrCreate(
                ['code' => $doctor['code']],
                [
                    'name' => $doctor['name'],
                    'specialty' => $doctor['specialty'],
                    'clinic_id' => $clinicId,
                    'is_active' => $doctor['is_active'],
                ],
            );
        }
    }
}
