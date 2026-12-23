<?php

use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Product;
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

function quotationItemActor(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function quotationItemPayload(Customer $customer, array $overrides = []): array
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
                'description' => 'Konsultasi implementasi',
                'unit' => 'mandays',
                'quantity' => '2',
                'unit_price' => '500000',
                'is_taxable' => true,
            ],
        ],
        ...$overrides,
    ];
}

test('create form lists only active products and never exposes cost price', function (string $role) {
    $actor = quotationItemActor($role);
    $active = Product::factory()->create([
        'name' => 'Konsultasi Implementasi',
        'description' => 'Pendampingan implementasi',
        'unit' => 'mandays',
        'base_price' => '500000.0000',
        'cost_price' => '300000.0000',
        'is_taxable' => true,
        'is_active' => true,
    ]);
    Product::factory()->create(['name' => 'Produk Nonaktif', 'is_active' => false]);
    Product::factory()->create(['name' => 'Produk Terhapus'])->delete();

    $this->actingAs($actor)
        ->get(route('quotations.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/create')
            ->where('taxRate', '11.00')
            ->has('products', 1)
            ->where('products.0.id', $active->id)
            ->where('products.0.name', 'Konsultasi Implementasi')
            ->where('products.0.description', 'Pendampingan implementasi')
            ->where('products.0.unit', 'mandays')
            ->where('products.0.base_price', '500000.0000')
            ->where('products.0.is_taxable', true)
            ->missing('products.0.cost_price')
        );
})->with(['sales_executive', 'sales_manager', 'admin', 'sales_admin']);

test('catalog item stores a server-side product snapshot that survives later catalog changes', function () {
    $actor = quotationItemActor('sales_manager');
    $customer = Customer::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Jasa Audit',
        'description' => 'Audit sistem',
        'unit' => 'paket',
        'base_price' => '125000.0000',
        'cost_price' => '75000.0000',
        'is_taxable' => false,
    ]);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationItemPayload($customer, [
            'items' => [
                [
                    'product_id' => $product->id,
                    'item_name' => 'Nama Palsu',
                    'description' => 'Deskripsi Palsu',
                    'unit' => 'pcs',
                    'quantity' => '3',
                    'unit_price' => '1',
                    'is_taxable' => true,
                    'sort_order' => 99,
                    'line_total' => 1,
                ],
            ],
        ]))
        ->assertRedirect();

    $quotation = Quotation::query()->sole();
    $item = $quotation->items()->sole();

    expect($quotation->subtotal)->toBe('375000.0000')
        ->and($quotation->dpp_amount)->toBe('0.0000')
        ->and($quotation->tax_amount)->toBe('0.0000')
        ->and($quotation->grand_total)->toBe('375000.0000')
        ->and($item->product_id)->toBe($product->id)
        ->and($item->sort_order)->toBe(1)
        ->and($item->item_name)->toBe('Jasa Audit')
        ->and($item->description)->toBe('Audit sistem')
        ->and($item->unit)->toBe('paket')
        ->and($item->quantity)->toBe('3.00')
        ->and($item->unit_price)->toBe('125000.0000')
        ->and($item->is_taxable)->toBeFalse()
        ->and($item->line_total)->toBe('375000.0000');

    $product->update([
        'name' => 'Nama Baru',
        'description' => 'Deskripsi Baru',
        'unit' => 'unit',
        'base_price' => '999999.0000',
        'is_taxable' => true,
        'is_active' => false,
    ]);

    expect($item->refresh()->item_name)->toBe('Jasa Audit')
        ->and($item->description)->toBe('Audit sistem')
        ->and($item->unit)->toBe('paket')
        ->and($item->unit_price)->toBe('125000.0000')
        ->and($item->is_taxable)->toBeFalse();

    $this->actingAs($actor)
        ->get(route('quotations.show', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quotation.items.0.product_id', $product->id)
            ->where('quotation.items.0.item_name', 'Jasa Audit')
            ->where('quotation.items.0.description', 'Audit sistem')
            ->where('quotation.items.0.unit', 'paket')
            ->where('quotation.items.0.unit_price', '125000.0000')
            ->where('quotation.items.0.is_taxable', false)
            ->where('quotation.items.0.line_total', '375000.0000')
        );
});

test('multi-row catalog and ad-hoc items keep submitted order and server totals', function () {
    $actor = quotationItemActor('sales_manager');
    $customer = Customer::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Produk Kena PPN',
        'base_price' => '1000000.0000',
        'is_taxable' => true,
    ]);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationItemPayload($customer, [
            'subtotal' => 1,
            'grand_total' => 1,
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Ongkir',
                    'description' => null,
                    'unit' => 'paket',
                    'quantity' => '2',
                    'unit_price' => '250000',
                    'is_taxable' => false,
                    'sort_order' => 99,
                    'line_total' => 1,
                ],
                [
                    'product_id' => $product->id,
                    'quantity' => '1',
                    'sort_order' => 0,
                ],
                [
                    'product_id' => null,
                    'item_name' => 'Pelatihan',
                    'description' => 'Sesi pelatihan',
                    'unit' => 'jam',
                    'quantity' => '0.5',
                    'unit_price' => '100000',
                    'is_taxable' => true,
                    'sort_order' => -1,
                ],
            ],
        ]))
        ->assertRedirect();

    $quotation = Quotation::query()->sole();
    $items = $quotation->items()->orderBy('sort_order')->get();

    expect($quotation->subtotal)->toBe('1550000.0000')
        ->and($quotation->dpp_amount)->toBe('1050000.0000')
        ->and($quotation->tax_amount)->toBe('115500.0000')
        ->and($quotation->grand_total)->toBe('1665500.0000')
        ->and($items)->toHaveCount(3)
        ->and($items[0]->product_id)->toBeNull()
        ->and($items[0]->sort_order)->toBe(1)
        ->and($items[0]->item_name)->toBe('Ongkir')
        ->and($items[0]->description)->toBeNull()
        ->and($items[0]->unit)->toBe('paket')
        ->and($items[0]->quantity)->toBe('2.00')
        ->and($items[0]->unit_price)->toBe('250000.0000')
        ->and($items[0]->is_taxable)->toBeFalse()
        ->and($items[0]->line_total)->toBe('500000.0000')
        ->and($items[1]->product_id)->toBe($product->id)
        ->and($items[1]->sort_order)->toBe(2)
        ->and($items[1]->item_name)->toBe('Produk Kena PPN')
        ->and($items[1]->line_total)->toBe('1000000.0000')
        ->and($items[2]->product_id)->toBeNull()
        ->and($items[2]->sort_order)->toBe(3)
        ->and($items[2]->item_name)->toBe('Pelatihan')
        ->and($items[2]->description)->toBe('Sesi pelatihan')
        ->and($items[2]->unit)->toBe('jam')
        ->and($items[2]->quantity)->toBe('0.50')
        ->and($items[2]->line_total)->toBe('50000.0000');

    $this->actingAs($actor)
        ->get(route('quotations.show', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('quotation.items', 3)
            ->where('quotation.items.0.item_name', 'Ongkir')
            ->where('quotation.items.0.product_id', null)
            ->where('quotation.items.1.item_name', 'Produk Kena PPN')
            ->where('quotation.items.1.product_id', $product->id)
            ->where('quotation.items.2.item_name', 'Pelatihan')
            ->where('quotation.items.2.product_id', null)
            ->where('quotation.items.2.description', 'Sesi pelatihan')
        );
});

test('inactive, deleted, and missing products are rejected for catalog items', function () {
    $actor = quotationItemActor('sales_manager');
    $customer = Customer::factory()->create();
    $inactive = Product::factory()->create(['is_active' => false]);
    $deleted = Product::factory()->create();
    $deleted->delete();

    foreach ([$inactive->id, $deleted->id, 999999] as $productId) {
        $this->actingAs($actor)
            ->post(route('quotations.store'), quotationItemPayload($customer, [
                'items' => [
                    [
                        'product_id' => $productId,
                        'quantity' => '1',
                    ],
                ],
            ]))
            ->assertSessionHasErrors('items.0.product_id');
    }

    expect(Quotation::count())->toBe(0)
        ->and(QuotationItem::count())->toBe(0);
});

test('item validation reports errors per row for catalog and ad-hoc items', function () {
    $actor = quotationItemActor('sales_manager');
    $customer = Customer::factory()->create();
    $product = Product::factory()->create(['is_active' => true]);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationItemPayload($customer, [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '0',
                    'unit_price' => '-5',
                    'is_taxable' => 'bukan-boolean',
                ],
                [
                    'product_id' => null,
                    'item_name' => '',
                    'unit' => '',
                    'quantity' => '1.234',
                    'unit_price' => '-5',
                    'is_taxable' => 'bukan-boolean',
                ],
            ],
        ]))
        ->assertSessionHasErrors([
            'items.0.quantity',
            'items.0.unit_price',
            'items.0.is_taxable',
            'items.1.item_name',
            'items.1.unit',
            'items.1.quantity',
            'items.1.unit_price',
            'items.1.is_taxable',
        ]);

    expect(Quotation::count())->toBe(0)
        ->and(QuotationItem::count())->toBe(0);
});
