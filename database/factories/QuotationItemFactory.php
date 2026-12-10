<?php

namespace Database\Factories;

use App\Models\Quotation;
use App\Models\QuotationItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuotationItem>
 */
class QuotationItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 10);
        $unitPrice = fake()->numberBetween(100_000, 20_000_000);

        return [
            'quotation_id' => Quotation::factory(),
            'product_id' => null,
            'sort_order' => 1,
            'item_name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'unit' => fake()->randomElement(['unit', 'pcs', 'paket', 'mandays']),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'discount_amount' => 0,
            'is_taxable' => true,
            'line_total' => $quantity * $unitPrice,
        ];
    }
}
