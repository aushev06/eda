<?php

namespace Database\Factories;

use App\Models\LunchCompany;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LunchCompany>
 */
class LunchCompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'address' => fake()->streetAddress(),
            'instructions' => null,
            'manager_phone' => null,
            'weekdays' => [1, 2, 3, 4, 5],
            'slot' => '12:30',
            'is_active' => true,
        ];
    }
}
