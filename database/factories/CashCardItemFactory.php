<?php

namespace Database\Factories;

use App\Models\CashCard;
use App\Models\CashCardItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashCardItem>
 */
class CashCardItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cash_card_id' => CashCard::factory(),
            'sort_order' => 0,
            'kind' => CashCardItem::KIND_ITEM,
            'description' => 'Penggantian '.fake()->word(),
            'volume' => fake()->numberBetween(1, 10),
            'unit' => 'Unit',
            'unit_price' => fake()->numberBetween(1, 20) * 100_000,
        ];
    }

    /**
     * Indicate that the row is a group heading.
     */
    public function group(string $name = 'Material'): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => CashCardItem::KIND_GROUP,
            'description' => $name,
            'volume' => null,
            'unit' => null,
            'unit_price' => null,
        ]);
    }
}
