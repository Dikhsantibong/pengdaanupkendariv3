<?php

namespace Database\Factories;

use App\Models\MonthlyBudget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonthlyBudget>
 */
class MonthlyBudgetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'year' => (int) now()->year,
            'month' => fake()->numberBetween(1, 12),
            'pagu_value' => fake()->numberBetween(10, 100) * 1_000_000,
        ];
    }
}
