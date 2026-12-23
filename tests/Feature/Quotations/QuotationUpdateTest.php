<?php

use App\Enums\QuotationStatus;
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

    $this->profile = CompanyProfile::create([
        'name' => 'PT Contoh',
        'code' => 'KREV',
        'address' => 'Jl. Contoh No. 1',
        'phone' => '+62 21 0000 0000',
        'email' => 'info@example.test',
        'default_terms' => 'Harga belum termasuk ongkir.',
        'default_tax_rate' => 11.00,
    ]);
});

function quotationUpdateActor(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function quotationUpdatePayload(Customer $customer, array $overrides = []): array
{
    return [
        'customer_id' => $customer->id,
        'quotation_date' => '2026-12-21',
        'valid_until' => '2027-01-20',
        'payment_terms' => 'Net 14',
        'terms_and_conditions' => 'Syarat baru.',
        'discount_type' => 'percentage',
        'discount_value' => '10',
        'items' => [
            [
                'product_id' => null,
                'item_name' => 'Jasa Baru',
                'description' => 'Pengganti item lama',
                'unit' => 'paket',
                'quantity' => '2',
                'unit_price' => '500000',
                'discount_type' => 'fixed',
                'discount_value' => '50000',
                'is_taxable' => true,
            ],
            [
                'product_id' => null,
                'item_name' => 'Ongkir Baru',
                'description' => null,
                'unit' => 'paket',
                'quantity' => '1',
                'unit_price' => '100000',
                'discount_type' => 'fixed',
                'discount_value' => '0',
                'is_taxable' => false,
            ],
        ],
        ...$overrides,
    ];
}

function quotationUpdateDraft(User $owner, array $attributes = []): Quotation
{
    $attributes['customer_id'] ??= Customer::factory()
        ->create(['sales_owner_id' => $owner->id])
        ->id;

    return Quotation::factory()->create([
        'created_by' => $owner->id,
        'quotation_number' => 'QT/2026/12/0001',
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
        'payment_terms' => 'Net 30',
        'terms_and_conditions' => 'Lama.',
        'subtotal' => '1000000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'dpp_amount' => '1000000.0000',
        'tax_rate' => '11.00',
        'tax_amount' => '110000.0000',
        'grand_total' => '1110000.0000',
        ...$attributes,
    ]);
}

test('edit form is prefilled with header, snapshot items, discounts, and only active products', function () {
    $owner = quotationUpdateActor('sales_executive');
    $customer = Customer::factory()->create([
        'sales_owner_id' => $owner->id,
        'company_name' => 'PT Pemilik',
    ]);
    $inactive = Product::factory()->create([
        'name' => 'Produk Nonaktif',
        'base_price' => '100000.0000',
    ]);
    $deleted = Product::factory()->create([
        'name' => 'Produk Terhapus',
        'base_price' => '200000.0000',
    ]);
    $active = Product::factory()->create([
        'name' => 'Produk Aktif',
        'is_active' => true,
    ]);
    $quotation = quotationUpdateDraft($owner, [
        'customer_id' => $customer->id,
        'discount_type' => 'percentage',
        'discount_value' => '5.0000',
    ]);

    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => $inactive->id,
        'sort_order' => 1,
        'item_name' => 'Snapshot Nonaktif',
        'description' => 'Deskripsi lama',
        'unit' => 'paket',
        'quantity' => '2.00',
        'unit_price' => '100000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '10000.0000',
        'discount_amount' => '10000.0000',
        'is_taxable' => true,
        'line_total' => '190000.0000',
    ]);
    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => $deleted->id,
        'sort_order' => 2,
        'item_name' => 'Snapshot Terhapus',
        'unit' => 'unit',
        'quantity' => '1.00',
        'unit_price' => '200000.0000',
        'discount_type' => 'percentage',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => false,
        'line_total' => '200000.0000',
    ]);
    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => null,
        'sort_order' => 3,
        'item_name' => 'Ad-hoc Lama',
        'description' => 'Tetap tampil',
        'unit' => 'jam',
        'quantity' => '1.50',
        'unit_price' => '50000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => true,
        'line_total' => '75000.0000',
    ]);

    $inactive->update(['is_active' => false]);
    $deleted->delete();

    $this->actingAs($owner)
        ->get(route('quotations.edit', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/edit')
            ->where('quotation.uuid', $quotation->uuid)
            ->where('quotation.quotation_number', 'QT/2026/12/0001')
            ->where('quotation.customer_id', $customer->id)
            ->where('quotation.quotation_date', '2026-12-20')
            ->where('quotation.valid_until', '2027-01-19')
            ->where('quotation.payment_terms', 'Net 30')
            ->where('quotation.terms_and_conditions', 'Lama.')
            ->where('quotation.discount_type', 'percentage')
            ->where('quotation.discount_value', '5.0000')
            ->where('taxRate', '11.00')
            ->has('quotation.items', 3)
            ->where('quotation.items.0.product_id', $inactive->id)
            ->where('quotation.items.0.item_name', 'Snapshot Nonaktif')
            ->where('quotation.items.0.description', 'Deskripsi lama')
            ->where('quotation.items.0.unit', 'paket')
            ->where('quotation.items.0.quantity', '2.00')
            ->where('quotation.items.0.unit_price', '100000.0000')
            ->where('quotation.items.0.discount_value', '10000.0000')
            ->where('quotation.items.0.is_taxable', true)
            ->where('quotation.items.1.product_id', $deleted->id)
            ->where('quotation.items.1.item_name', 'Snapshot Terhapus')
            ->where('quotation.items.1.is_taxable', false)
            ->where('quotation.items.2.product_id', null)
            ->where('quotation.items.2.item_name', 'Ad-hoc Lama')
            ->where('quotation.items.2.description', 'Tetap tampil')
            ->has('products', 1)
            ->where('products.0.id', $active->id)
            ->where('customers.0.id', $customer->id)
        );
});

test('owner can update draft, replacing items, recalculating totals, preserving protected fields, and logging updated', function () {
    $owner = quotationUpdateActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);

    $this->actingAs($owner)
        ->post(route('quotations.store'), [
            'customer_id' => $customer->id,
            'quotation_date' => '2026-12-20',
            'valid_until' => '2027-01-19',
            'payment_terms' => 'Net 30',
            'terms_and_conditions' => 'Syarat lama.',
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Item Lama',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '1',
                    'unit_price' => '1000000',
                    'is_taxable' => true,
                ],
            ],
        ])
        ->assertRedirect();

    $quotation = Quotation::query()->sole();
    $oldItemIds = $quotation->items()->pluck('id')->all();
    $originalUuid = $quotation->uuid;
    $originalNumber = $quotation->quotation_number;
    $originalCreator = $quotation->created_by;
    $originalTaxRate = $quotation->tax_rate;

    $this->profile->update(['default_tax_rate' => 12.5]);

    $response = $this->actingAs($owner)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($customer, [
            'uuid' => '00000000-0000-0000-0000-000000000000',
            'quotation_number' => 'QT/1999/01/9999',
            'created_by' => 999,
            'status' => 'approved',
            'revision_number' => 9,
            'is_latest' => false,
            'tax_rate' => 0,
            'subtotal' => 1,
            'discount_amount' => 1,
            'dpp_amount' => 1,
            'tax_amount' => 1,
            'grand_total' => 1,
        ]));

    $response->assertRedirect(route('quotations.show', $quotation));
    $quotation->refresh();

    expect($quotation->uuid)->toBe($originalUuid)
        ->and($quotation->quotation_number)->toBe($originalNumber)
        ->and($quotation->created_by)->toBe($originalCreator)
        ->and($quotation->status)->toBe(QuotationStatus::Draft)
        ->and($quotation->revision_number)->toBe(0)
        ->and($quotation->is_latest)->toBeTrue()
        ->and($quotation->tax_rate)->toBe($originalTaxRate)
        ->and($quotation->payment_terms)->toBe('Net 14')
        ->and($quotation->quotation_date->toDateString())->toBe('2026-12-21')
        ->and($quotation->valid_until->toDateString())->toBe('2027-01-20')
        ->and($quotation->terms_and_conditions)->toBe('Syarat baru.')
        ->and($quotation->subtotal)->toBe('1050000.0000')
        ->and($quotation->discount_type)->toBe('percentage')
        ->and($quotation->discount_value)->toBe('10.0000')
        ->and($quotation->discount_amount)->toBe('105000.0000')
        ->and($quotation->dpp_amount)->toBe('855000.0000')
        ->and($quotation->tax_rate)->toBe('11.00')
        ->and($quotation->tax_amount)->toBe('94050.0000')
        ->and($quotation->grand_total)->toBe('1039050.0000');

    $items = $quotation->items()->orderBy('sort_order')->get();

    expect($items)->toHaveCount(2)
        ->and(QuotationItem::query()->whereIn('id', $oldItemIds)->count())->toBe(0)
        ->and($items[0]->sort_order)->toBe(1)
        ->and($items[0]->item_name)->toBe('Jasa Baru')
        ->and($items[0]->line_total)->toBe('950000.0000')
        ->and($items[1]->sort_order)->toBe(2)
        ->and($items[1]->item_name)->toBe('Ongkir Baru')
        ->and($items[1]->line_total)->toBe('100000.0000');

    $logs = $quotation->logs()->orderBy('id')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs[0]->action)->toBe('created')
        ->and($logs[1]->action)->toBe('updated')
        ->and($logs[1]->user_id)->toBe($owner->id)
        ->and($logs[1]->ip_address)->toBe('127.0.0.1');
});

test('sales manager and admin can update any draft', function (string $role) {
    $owner = quotationUpdateActor('sales_executive');
    $actor = quotationUpdateActor($role);
    $quotation = quotationUpdateDraft($owner);

    $this->actingAs($actor)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($quotation->customer))
        ->assertRedirect(route('quotations.show', $quotation));

    expect($quotation->refresh()->grand_total)->toBe('1039050.0000')
        ->and($quotation->logs()->where('action', 'updated')->where('user_id', $actor->id)->exists())->toBeTrue();
})->with(['sales_manager', 'admin']);

test('sales admin can update their own draft', function () {
    $actor = quotationUpdateActor('sales_admin');
    $quotation = quotationUpdateDraft($actor);

    $this->actingAs($actor)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($quotation->customer))
        ->assertRedirect(route('quotations.show', $quotation));

    expect($quotation->refresh()->grand_total)->toBe('1039050.0000')
        ->and($quotation->logs()->where('action', 'updated')->where('user_id', $actor->id)->exists())->toBeTrue();
});

test('existing catalog snapshots are preserved when the catalog product is later changed', function () {
    $owner = quotationUpdateActor('sales_manager');
    $customer = Customer::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Nama Lama',
        'description' => 'Deskripsi lama',
        'unit' => 'pcs',
        'base_price' => '100000.0000',
        'is_taxable' => true,
    ]);
    $quotation = quotationUpdateDraft($owner, ['customer_id' => $customer->id]);

    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => $product->id,
        'sort_order' => 1,
        'item_name' => 'Nama Lama',
        'description' => 'Deskripsi lama',
        'unit' => 'pcs',
        'quantity' => '1.00',
        'unit_price' => '100000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => true,
        'line_total' => '100000.0000',
    ]);

    $product->update([
        'name' => 'Nama Baru',
        'description' => 'Deskripsi baru',
        'unit' => 'box',
        'base_price' => '999999.0000',
        'is_taxable' => false,
    ]);

    $this->actingAs($owner)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($customer, [
            'discount_type' => 'fixed',
            'discount_value' => '0',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2',
                ],
            ],
        ]))
        ->assertRedirect(route('quotations.show', $quotation));

    $quotation->refresh();
    $item = $quotation->items()->sole();

    expect($item->item_name)->toBe('Nama Lama')
        ->and($item->description)->toBe('Deskripsi lama')
        ->and($item->unit)->toBe('pcs')
        ->and($item->unit_price)->toBe('100000.0000')
        ->and($item->is_taxable)->toBeTrue()
        ->and($item->quantity)->toBe('2.00')
        ->and($item->line_total)->toBe('200000.0000')
        ->and($quotation->grand_total)->toBe('222000.0000');
});

test('unauthorized update attempts are forbidden and leave data unchanged', function () {
    $owner = quotationUpdateActor('sales_executive');
    $quotation = quotationUpdateDraft($owner);
    $originalUpdatedAt = $quotation->updated_at;

    $cases = [
        [quotationUpdateActor('sales_executive'), $quotation],
        [quotationUpdateActor('sales_admin'), $quotation],
        [quotationUpdateActor('director'), $quotation],
        [quotationUpdateActor('finance'), $quotation],
        [User::factory()->create(), $quotation],
        [quotationUpdateActor('sales_manager'), quotationUpdateDraft($owner, [
            'status' => QuotationStatus::Submitted,
            'quotation_number' => 'QT/2026/12/0002',
        ])],
    ];

    foreach ($cases as [$actor, $target]) {
        $target->refresh();
        $before = $target->only(['subtotal', 'grand_total', 'payment_terms']);
        $beforeUpdatedAt = $target->updated_at->toDateTimeString();
        $itemIds = $target->items()->pluck('id')->all();

        $this->actingAs($actor)
            ->put(route('quotations.update', $target), quotationUpdatePayload($target->customer))
            ->assertForbidden();

        $this->actingAs($actor)
            ->get(route('quotations.edit', $target))
            ->assertForbidden();

        $target->refresh();

        expect($target->only(['subtotal', 'grand_total', 'payment_terms']))->toBe($before)
            ->and($target->updated_at->toDateTimeString())->toBe($beforeUpdatedAt)
            ->and($target->items()->pluck('id')->all())->toBe($itemIds)
            ->and($target->logs()->where('action', 'updated')->exists())->toBeFalse();
    }

    expect($quotation->refresh()->updated_at->equalTo($originalUpdatedAt))->toBeTrue();
});

test('inactive and deleted product snapshots stay on existing rows but cannot be added as new rows', function () {
    $owner = quotationUpdateActor('sales_manager');
    $customer = Customer::factory()->create();
    $inactive = Product::factory()->create([
        'name' => 'Produk Nonaktif',
        'description' => 'Deskripsi snapshot',
        'unit' => 'paket',
        'base_price' => '100000.0000',
        'is_taxable' => false,
    ]);
    $deleted = Product::factory()->create([
        'name' => 'Produk Terhapus',
        'base_price' => '200000.0000',
        'is_taxable' => true,
    ]);
    $quotation = quotationUpdateDraft($owner, ['customer_id' => $customer->id]);

    $inactiveItem = QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => $inactive->id,
        'sort_order' => 1,
        'item_name' => 'Snapshot Nonaktif',
        'description' => 'Deskripsi snapshot',
        'unit' => 'paket',
        'quantity' => '1.00',
        'unit_price' => '100000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => false,
        'line_total' => '100000.0000',
    ]);
    $deletedItem = QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => $deleted->id,
        'sort_order' => 2,
        'item_name' => 'Snapshot Terhapus',
        'description' => null,
        'unit' => 'unit',
        'quantity' => '1.00',
        'unit_price' => '200000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => true,
        'line_total' => '200000.0000',
    ]);

    $inactive->update(['is_active' => false]);
    $deleted->delete();

    $this->actingAs($owner)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($customer, [
            'discount_type' => 'fixed',
            'discount_value' => '0',
            'items' => [
                [
                    'product_id' => $inactive->id,
                    'quantity' => '2',
                ],
                [
                    'product_id' => $deleted->id,
                    'quantity' => '1',
                ],
            ],
        ]))
        ->assertRedirect(route('quotations.show', $quotation));

    $quotation->refresh();
    $items = $quotation->items()->orderBy('sort_order')->get();

    expect($items)->toHaveCount(2)
        ->and(QuotationItem::query()->whereIn('id', [$inactiveItem->id, $deletedItem->id])->count())->toBe(0)
        ->and($items[0]->product_id)->toBe($inactive->id)
        ->and($items[0]->item_name)->toBe('Snapshot Nonaktif')
        ->and($items[0]->description)->toBe('Deskripsi snapshot')
        ->and($items[0]->unit)->toBe('paket')
        ->and($items[0]->unit_price)->toBe('100000.0000')
        ->and($items[0]->is_taxable)->toBeFalse()
        ->and($items[0]->quantity)->toBe('2.00')
        ->and($items[1]->product_id)->toBe($deleted->id)
        ->and($items[1]->item_name)->toBe('Snapshot Terhapus')
        ->and($items[1]->unit_price)->toBe('200000.0000')
        ->and($items[1]->is_taxable)->toBeTrue()
        ->and($quotation->subtotal)->toBe('400000.0000');

    $beforeGrandTotal = $quotation->grand_total;
    $newInactive = Product::factory()->create(['is_active' => false]);
    $newDeleted = Product::factory()->create();
    $newDeleted->delete();

    foreach ([$newInactive->id, $newDeleted->id] as $productId) {
        $this->actingAs($owner)
            ->put(route('quotations.update', $quotation), quotationUpdatePayload($customer, [
                'items' => [
                    [
                        'product_id' => $productId,
                        'quantity' => '1',
                    ],
                ],
            ]))
            ->assertSessionHasErrors('items.0.product_id');
    }

    expect($quotation->refresh()->grand_total)->toBe($beforeGrandTotal)
        ->and($quotation->items()->count())->toBe(2);

    $this->actingAs($owner)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($customer, [
            'items' => [
                [
                    'product_id' => $inactive->id,
                    'quantity' => '1',
                ],
                [
                    'product_id' => $inactive->id,
                    'quantity' => '1',
                ],
            ],
        ]))
        ->assertSessionHasErrors('items.1.product_id');

    expect($quotation->refresh()->grand_total)->toBe($beforeGrandTotal)
        ->and($quotation->items()->count())->toBe(2);
});

test('update applies the same header, item, and discount validation with per-column errors', function () {
    $owner = quotationUpdateActor('sales_manager');
    $quotation = quotationUpdateDraft($owner);

    $this->actingAs($owner)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($quotation->customer, [
            'customer_id' => '',
            'quotation_date' => 'not-a-date',
            'valid_until' => '2020-01-01',
            'payment_terms' => '',
            'discount_type' => 'bogus',
            'discount_value' => '-5',
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => '',
                    'description' => null,
                    'unit' => '',
                    'quantity' => '0',
                    'unit_price' => '-1',
                    'discount_type' => 'bogus',
                    'discount_value' => '-1',
                    'is_taxable' => 'bukan-boolean',
                ],
            ],
        ]))
        ->assertSessionHasErrors([
            'customer_id',
            'quotation_date',
            'valid_until',
            'payment_terms',
            'discount_type',
            'discount_value',
            'items.0.item_name',
            'items.0.unit',
            'items.0.quantity',
            'items.0.unit_price',
            'items.0.discount_type',
            'items.0.discount_value',
            'items.0.is_taxable',
        ]);

    $this->actingAs($owner)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($quotation->customer, [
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

    $this->actingAs($owner)
        ->put(route('quotations.update', $quotation), quotationUpdatePayload($quotation->customer, [
            'discount_type' => 'fixed',
            'discount_value' => '1000.0001',
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Baris',
                    'description' => null,
                    'unit' => 'unit',
                    'quantity' => '1',
                    'unit_price' => '1000',
                    'discount_type' => 'fixed',
                    'discount_value' => '0',
                    'is_taxable' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors('discount_value');

    expect($quotation->refresh()->grand_total)->toBe('1110000.0000')
        ->and($quotation->payment_terms)->toBe('Net 30')
        ->and($quotation->logs()->where('action', 'updated')->exists())->toBeFalse();
});

test('list and detail expose update permission flags according to policy', function () {
    $owner = quotationUpdateActor('sales_executive');
    $other = quotationUpdateActor('sales_executive');
    $manager = quotationUpdateActor('sales_manager');
    $director = quotationUpdateActor('director');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);
    $draft = quotationUpdateDraft($owner, [
        'customer_id' => $customer->id,
        'quotation_number' => 'QT/2026/12/0001',
    ]);
    $submitted = quotationUpdateDraft($owner, [
        'customer_id' => $customer->id,
        'quotation_number' => 'QT/2026/12/0002',
        'status' => QuotationStatus::Submitted,
    ]);

    $this->actingAs($owner)
        ->get(route('quotations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quotations.0.uuid', $submitted->uuid)
            ->where('quotations.0.canUpdate', false)
            ->where('quotations.1.uuid', $draft->uuid)
            ->where('quotations.1.canUpdate', true)
        );

    $this->actingAs($owner)
        ->get(route('quotations.show', $draft))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', true));

    $this->actingAs($owner)
        ->get(route('quotations.show', $submitted))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));

    $this->actingAs($other)
        ->get(route('quotations.index'))
        ->assertInertia(fn (Assert $page) => $page->has('quotations', 0));

    $this->actingAs($manager)
        ->get(route('quotations.show', $draft))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', true));

    $this->actingAs($director)
        ->get(route('quotations.show', $draft))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));
});
