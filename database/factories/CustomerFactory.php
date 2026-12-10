<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sales_owner_id' => User::factory(),
            'company_name' => fake()->company(),
            'pic_name' => fake()->name(),
            'pic_title' => fake()->jobTitle(),
            'email' => fake()->unique()->companyEmail(),
            'phone' => fake()->numerify('+62 8## #### ####'),
            'npwp' => fake()->numerify('##.###.###.#-###.###'),
            'billing_address' => fake()->address(),
            'default_payment_terms' => fake()->randomElement(['Net 14', 'Net 30', 'DP 50%']),
        ];
    }
}
