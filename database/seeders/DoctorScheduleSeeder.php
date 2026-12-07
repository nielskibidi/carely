<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Database\Seeder;
use RuntimeException;

class DoctorScheduleSeeder extends Seeder
{
    /**
     * Sample weekly practice schedules and quotas. All data is fictional and is not
     * a hospital operating policy.
     *
     * Times are stored as SQL TIME strings, and day_of_week uses 1 = Monday to
     * 7 = Sunday. The seeder matches the unique (doctor, day, start time) key, so
     * re-running it never duplicates rows and never overwrites edited quotas.
     *
     * @var array<int, array{doctor_code: string, day_of_week: int, start_time: string, end_time: string, quota: int, slot_minutes: int}>
     */
    private const SCHEDULES = [
        ['doctor_code' => 'DR-001', 'day_of_week' => 1, 'start_time' => '08:00:00', 'end_time' => '12:00:00', 'quota' => 24, 'slot_minutes' => 10],
        ['doctor_code' => 'DR-001', 'day_of_week' => 3, 'start_time' => '08:00:00', 'end_time' => '12:00:00', 'quota' => 24, 'slot_minutes' => 10],
        ['doctor_code' => 'DR-001', 'day_of_week' => 5, 'start_time' => '13:00:00', 'end_time' => '16:00:00', 'quota' => 18, 'slot_minutes' => 10],
        ['doctor_code' => 'DR-002', 'day_of_week' => 2, 'start_time' => '09:00:00', 'end_time' => '12:00:00', 'quota' => 12, 'slot_minutes' => 15],
        ['doctor_code' => 'DR-002', 'day_of_week' => 4, 'start_time' => '09:00:00', 'end_time' => '12:00:00', 'quota' => 12, 'slot_minutes' => 15],
        ['doctor_code' => 'DR-003', 'day_of_week' => 1, 'start_time' => '13:00:00', 'end_time' => '16:00:00', 'quota' => 18, 'slot_minutes' => 10],
        ['doctor_code' => 'DR-003', 'day_of_week' => 4, 'start_time' => '08:00:00', 'end_time' => '11:00:00', 'quota' => 18, 'slot_minutes' => 10],
        ['doctor_code' => 'DR-004', 'day_of_week' => 2, 'start_time' => '08:00:00', 'end_time' => '11:00:00', 'quota' => 18, 'slot_minutes' => 10],
        ['doctor_code' => 'DR-004', 'day_of_week' => 5, 'start_time' => '08:00:00', 'end_time' => '11:00:00', 'quota' => 18, 'slot_minutes' => 10],
        ['doctor_code' => 'DR-005', 'day_of_week' => 3, 'start_time' => '09:00:00', 'end_time' => '12:00:00', 'quota' => 12, 'slot_minutes' => 15],
        ['doctor_code' => 'DR-006', 'day_of_week' => 2, 'start_time' => '16:00:00', 'end_time' => '19:00:00', 'quota' => 12, 'slot_minutes' => 15],
        ['doctor_code' => 'DR-006', 'day_of_week' => 6, 'start_time' => '09:00:00', 'end_time' => '12:00:00', 'quota' => 12, 'slot_minutes' => 15],
        ['doctor_code' => 'DR-007', 'day_of_week' => 1, 'start_time' => '16:00:00', 'end_time' => '19:00:00', 'quota' => 18, 'slot_minutes' => 10],
        ['doctor_code' => 'DR-007', 'day_of_week' => 6, 'start_time' => '08:00:00', 'end_time' => '12:00:00', 'quota' => 24, 'slot_minutes' => 10],
    ];

    /**
     * Seed sample doctor schedules. Safe to run multiple times.
     *
     * Run DoctorSeeder first so every doctor code can be resolved.
     */
    public function run(): void
    {
        $doctorIds = Doctor::withTrashed()
            ->whereIn('code', array_column(self::SCHEDULES, 'doctor_code'))
            ->pluck('id', 'code');

        foreach (self::SCHEDULES as $schedule) {
            $doctorId = $doctorIds[$schedule['doctor_code']] ?? null;

            if ($doctorId === null) {
                throw new RuntimeException(
                    "Doctor [{$schedule['doctor_code']}] is missing. Run DoctorSeeder before DoctorScheduleSeeder.",
                );
            }

            DoctorSchedule::firstOrCreate(
                [
                    'doctor_id' => $doctorId,
                    'day_of_week' => $schedule['day_of_week'],
                    'start_time' => $schedule['start_time'],
                ],
                [
                    'end_time' => $schedule['end_time'],
                    'quota' => $schedule['quota'],
                    'slot_minutes' => $schedule['slot_minutes'],
                ],
            );
        }
    }
}
