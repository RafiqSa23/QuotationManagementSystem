<?php

use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    CompanyProfile::create([
        'name' => 'PT Contoh',
        'code' => 'KREV',
        'address' => 'Jl. Contoh No. 1',
        'phone' => '+62 21 0000 0000',
        'email' => 'info@example.test',
        'default_terms' => 'Harga belum termasuk ongkir.',
        'default_tax_rate' => 11.00,
    ]);
});

function quotationDiscountActor(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function quotationDiscountPayload(Customer $customer, array $overrides = []): array
{
    return [
        'customer_id' => $customer->id,
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
        'payment_terms' => 'Net 30',
        'terms_and_conditions' => 'Harga belum termasuk ongkir.',
        'items' => [
            [
                'product_id' => null,
                'item_name' => 'Jasa Konsultasi',
                'description' => null,
                'unit' => 'mandays',
                'quantity' => '1',
                'unit_price' => '1000000',
                'is_taxable' => true,
            ],
        ],
        ...$overrides,
    ];
}

test('stores draft with line and global discounts and ignores client totals', function () {
    $actor = quotationDiscountActor('sales_manager');
    $customer = Customer::factory()->create();

    $response = $this->actingAs($actor)
        ->post(route('quotations.store'), quotationDiscountPayload($customer, [
            'tax_rate' => 0,
            'subtotal' => 1,
            'discount_type' => 'percentage',
            'discount_value' => '10',
            'discount_amount' => 999,
            'dpp_amount' => 999,
            'tax_amount' => 999,
            'grand_total' => 999,
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Baris Kena PPN',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '2',
                    'unit_price' => '500000',
                    'discount_type' => 'percentage',
                    'discount_value' => '10',
                    'discount_amount' => 123,
                    'line_total' => 1,
                    'is_taxable' => true,
                ],
                [
                    'product_id' => null,
                    'item_name' => 'Baris Non-PPN',
                    'description' => null,
                    'unit' => 'paket',
                    'quantity' => '1',
                    'unit_price' => '500000',
                    'discount_type' => 'fixed',
                    'discount_value' => '50000',
                    'discount_amount' => 999,
                    'line_total' => 1,
                    'is_taxable' => false,
                ],
            ],
        ]));

    $quotation = Quotation::query()->sole();
    $items = $quotation->items()->orderBy('sort_order')->get();

    $response->assertRedirect(route('quotations.show', $quotation));

    expect($quotation->subtotal)->toBe('1350000.0000')
        ->and($quotation->discount_type)->toBe('percentage')
        ->and($quotation->discount_value)->toBe('10.0000')
        ->and($quotation->discount_amount)->toBe('135000.0000')
        ->and($quotation->dpp_amount)->toBe('810000.0000')
        ->and($quotation->tax_rate)->toBe('11.00')
        ->and($quotation->tax_amount)->toBe('89100.0000')
        ->and($quotation->grand_total)->toBe('1304100.0000')
        ->and($items)->toHaveCount(2)
        ->and($items[0]->discount_type)->toBe('percentage')
        ->and($items[0]->discount_value)->toBe('10.0000')
        ->and($items[0]->discount_amount)->toBe('100000.0000')
        ->and($items[0]->line_total)->toBe('900000.0000')
        ->and($items[1]->discount_type)->toBe('fixed')
        ->and($items[1]->discount_value)->toBe('50000.0000')
        ->and($items[1]->discount_amount)->toBe('50000.0000')
        ->and($items[1]->line_total)->toBe('450000.0000');

    $this->actingAs($actor)
        ->get(route('quotations.show', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quotation.subtotal', '1350000.0000')
            ->where('quotation.discount_type', 'percentage')
            ->where('quotation.discount_value', '10.0000')
            ->where('quotation.discount_amount', '135000.0000')
            ->where('quotation.dpp_amount', '810000.0000')
            ->where('quotation.tax_amount', '89100.0000')
            ->where('quotation.grand_total', '1304100.0000')
            ->where('quotation.items.0.discount_amount', '100000.0000')
            ->where('quotation.items.0.line_total', '900000.0000')
            ->where('quotation.items.1.discount_amount', '50000.0000')
            ->where('quotation.items.1.line_total', '450000.0000')
        );
});

test('stores a fixed global discount allocated proportionally across rows', function () {
    $actor = quotationDiscountActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $actor->id]);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationDiscountPayload($customer, [
            'discount_type' => 'fixed',
            'discount_value' => '150000',
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Baris Kena PPN',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '1',
                    'unit_price' => '1000000',
                    'is_taxable' => true,
                ],
                [
                    'product_id' => null,
                    'item_name' => 'Baris Non-PPN',
                    'description' => null,
                    'unit' => 'paket',
                    'quantity' => '1',
                    'unit_price' => '500000',
                    'is_taxable' => false,
                ],
            ],
        ]))
        ->assertRedirect();

    $quotation = Quotation::query()->sole();

    expect($quotation->subtotal)->toBe('1500000.0000')
        ->and($quotation->discount_type)->toBe('fixed')
        ->and($quotation->discount_value)->toBe('150000.0000')
        ->and($quotation->discount_amount)->toBe('150000.0000')
        ->and($quotation->dpp_amount)->toBe('900000.0000')
        ->and($quotation->tax_amount)->toBe('99000.0000')
        ->and($quotation->grand_total)->toBe('1449000.0000');
});

test('rejects invalid discount types and negative values per column', function () {
    $actor = quotationDiscountActor('sales_manager');
    $customer = Customer::factory()->create();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationDiscountPayload($customer, [
            'discount_type' => 'bogus',
            'discount_value' => '-5',
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Baris',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '1',
                    'unit_price' => '1000',
                    'discount_type' => 'bogus',
                    'discount_value' => '-1',
                    'is_taxable' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors([
            'discount_type',
            'discount_value',
            'items.0.discount_type',
            'items.0.discount_value',
        ]);

    expect(Quotation::count())->toBe(0)
        ->and(QuotationItem::count())->toBe(0);
});

test('rejects percentages above 100 for line and global discounts', function () {
    $actor = quotationDiscountActor('sales_manager');
    $customer = Customer::factory()->create();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationDiscountPayload($customer, [
            'discount_type' => 'percentage',
            'discount_value' => '101',
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Baris',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '1',
                    'unit_price' => '1000',
                    'discount_type' => 'percentage',
                    'discount_value' => '150',
                    'is_taxable' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors(['discount_value', 'items.0.discount_value']);

    expect(Quotation::count())->toBe(0);
});

test('rejects fixed line and global discounts above their base values', function () {
    $actor = quotationDiscountActor('sales_manager');
    $customer = Customer::factory()->create();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationDiscountPayload($customer, [
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Baris Valid',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '1',
                    'unit_price' => '100000',
                    'discount_type' => 'fixed',
                    'discount_value' => '100000',
                    'is_taxable' => true,
                ],
                [
                    'product_id' => null,
                    'item_name' => 'Baris Melebihi',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '2',
                    'unit_price' => '100000',
                    'discount_type' => 'fixed',
                    'discount_value' => '200000.0001',
                    'is_taxable' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors('items.1.discount_value');

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationDiscountPayload($customer, [
            'discount_type' => 'fixed',
            'discount_value' => '1000000.0001',
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Baris',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '1',
                    'unit_price' => '1000000',
                    'is_taxable' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors('discount_value');

    expect(Quotation::count())->toBe(0)
        ->and(QuotationItem::count())->toBe(0);
});
