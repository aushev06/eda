<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\LunchCompany;
use App\Models\LunchCompanyMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LunchCompanyMember>
 */
class LunchCompanyMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lunch_company_id' => LunchCompany::factory(),
            'customer_id' => Customer::factory(),
        ];
    }
}
