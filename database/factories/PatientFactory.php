<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\InsuranceType;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'medical_record_no' => str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'nik' => fake()->unique()->numerify('################'),
            'full_name' => fake()->name(),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-80 years', '-1 year')->format('Y-m-d'),
            'estimated_age' => null,
            'gender' => fake()->randomElement([Gender::Male, Gender::Female]),
            'address' => fake()->address(),
            'phone' => fake()->numerify('08##########'),
            'email' => fake()->safeEmail(),
            'blood_type' => fake()->randomElement(['A', 'B', 'AB', 'O']),
            'religion' => fake()->randomElement(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha']),
            'marital_status' => fake()->randomElement(['Belum menikah', 'Menikah', 'Cerai']),
            'occupation' => fake()->jobTitle(),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => fake()->numerify('08##########'),
            'insurance_type' => InsuranceType::None,
            'insurance_no' => null,
            'is_incomplete' => false,
        ];
    }

    /**
     * Minimal emergency (IGD) record without identity or contact details.
     */
    public function incomplete(): static
    {
        return $this->state(fn (array $attributes): array => [
            'nik' => null,
            'birth_place' => null,
            'birth_date' => null,
            'estimated_age' => fake()->numberBetween(1, 120),
            'address' => null,
            'phone' => null,
            'email' => null,
            'blood_type' => null,
            'religion' => null,
            'marital_status' => null,
            'occupation' => null,
            'emergency_contact_name' => null,
            'emergency_contact_phone' => null,
            'insurance_type' => InsuranceType::None,
            'insurance_no' => null,
            'is_incomplete' => true,
        ]);
    }
}
