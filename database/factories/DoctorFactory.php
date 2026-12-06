<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper(fake()->unique()->bothify('DR-###')),
            'name' => fake()->name(),
            'specialty' => fake()->randomElement([
                'Dokter Umum',
                'Dokter Gigi',
                'Spesialis Anak',
                'Spesialis Penyakit Dalam',
                'Spesialis Mata',
            ]),
            'clinic_id' => Clinic::factory(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
