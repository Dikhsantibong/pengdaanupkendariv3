<?php

namespace Database\Factories;

use App\Enums\CashCardState;
use App\Enums\UlGroup;
use App\Models\CashCard;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashCard>
 */
class CashCardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Pembelian '.fake()->word(),
            'ul_group' => UlGroup::WuaWua,
            'location' => 'PLTD Wua Wua',
            'period_year' => (int) now()->format('Y'),
            'period_month' => (int) now()->format('n'),
            'value' => fake()->numberBetween(1, 50) * 1_000_000,
            'volume' => fake()->numberBetween(1, 20),
            'unit_of_measure' => 'Unit',
            'state' => CashCardState::Draft,
            'proposed_by' => User::factory(),
        ];
    }

    /**
     * Indicate that TL Keuangan processed it: it spends the pagu.
     */
    public function processed(): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => CashCardState::Selesai,
            'processed_at' => now(),
        ]);
    }
}
