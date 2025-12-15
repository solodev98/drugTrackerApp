<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserDrug>
 */
class UserDrugFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'rxcui' => (string) fake()->numberBetween(100000, 999999),
            'drug_name' => fake()->words(3, true) . ' ' . fake()->numberBetween(100, 500) . ' MG',
            'base_names' => [fake()->word()],
            'dose_form_group_names' => ['Oral Tablet'],
        ];
    }
}
