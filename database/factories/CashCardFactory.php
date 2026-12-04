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
            'title' => 'Pembelian '.fake()->words(3, true),
            'ul_group' => UlGroup::WuaWua,
            'location' => 'PLTD Wua Wua',
            'value' => fake()->numberBetween(1, 50) * 1_000_000,
            'volume' => fake()->numberBetween(1, 20),
            'unit_of_measure' => 'Unit',
            'state' => CashCardState::Draft,
            'proposed_by' => User::factory(),
        ];
    }
}
