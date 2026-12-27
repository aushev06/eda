<?php

namespace Database\Factories;

use App\Models\LunchCombo;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LunchCombo>
 */
class LunchComboFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'weekday' => 1,
            'name' => fake()->unique()->words(3, true),
            'price' => 350,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (LunchCombo $combo) {
            if ($combo->products()->doesntExist()) {
                $combo->products()->attach(Product::factory()->count(2)->create());
            }
        });
    }
}
