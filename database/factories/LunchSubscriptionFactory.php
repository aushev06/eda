<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\LunchSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LunchSubscription>
 */
class LunchSubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'weekdays' => [1, 2, 3, 4, 5],
            'slot' => '12:00',
            'portions' => 1,
            'street' => fake()->streetAddress(),
            'starts_on' => '2026-01-01',
        ];
    }
}
