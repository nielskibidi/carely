<?php

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<DoctorSchedule>
 */
class DoctorScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startTime = fake()->randomElement(['08:00:00', '10:00:00', '13:00:00', '16:00:00']);

        return [
            'doctor_id' => Doctor::factory(),
            'day_of_week' => fake()->numberBetween(1, 6),
            'start_time' => $startTime,
            'end_time' => Carbon::parse($startTime)->addHours(2)->format('H:i:s'),
            'quota' => fake()->numberBetween(10, 30),
            'slot_minutes' => fake()->randomElement([10, 15, 20]),
        ];
    }
}
