<?php

namespace Database\Factories;

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Quotation>
 */
class QuotationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'customer_id' => Customer::factory(),
            'created_by' => User::factory(),
            'approved_by' => null,
            'root_quotation_id' => null,
            'parent_quotation_id' => null,
            'quotation_number' => sprintf(
                'QT/%s/%s/%04d',
                now()->timezone('Asia/Jakarta')->format('Y'),
                now()->timezone('Asia/Jakarta')->format('m'),
                fake()->unique()->numberBetween(1, 9999),
            ),
            'revision_number' => 0,
            'is_latest' => true,
            'status' => QuotationStatus::Draft,
            'quotation_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'payment_terms' => 'Net 30',
            'terms_and_conditions' => null,
            'rejection_reason' => null,
            'subtotal' => 0,
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'discount_amount' => 0,
            'dpp_amount' => 0,
            'tax_rate' => 11.00,
            'tax_amount' => 0,
            'grand_total' => 0,
        ];
    }
}
