<?php

use App\Enums\QuotationStatus;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\DocumentSequence;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\QuotationLog;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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

function quotationCreateActor(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function quotationCreatePayload(Customer $customer, array $overrides = []): array
{
    return [
        'customer_id' => $customer->id,
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
        'payment_terms' => 'Net 30',
        'terms_and_conditions' => 'Harga belum termasuk ongkir.',
        'items' => [
            [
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

test('roles with create permission can open the create form and see allowed customers and defaults', function (string $role) {
    $actor = quotationCreateActor($role);
    $ownCustomer = Customer::factory()->create([
        'sales_owner_id' => $actor->id,
        'company_name' => 'PT Sendiri',
        'default_payment_terms' => 'Net 14',
    ]);
    $otherCustomer = Customer::factory()->create([
        'sales_owner_id' => quotationCreateActor('sales_executive')->id,
        'company_name' => 'PT Lain',
    ]);
    $deleted = Customer::factory()->create([
        'sales_owner_id' => $actor->id,
        'company_name' => 'PT Terhapus',
    ]);
    $deleted->delete();

    $response = $this->actingAs($actor)
        ->get(route('quotations.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/create')
            ->where('defaultTerms', 'Harga belum termasuk ongkir.')
        );

    if ($role === 'sales_executive') {
        $response->assertInertia(fn (Assert $page) => $page
            ->has('customers', 1)
            ->where('customers.0.id', $ownCustomer->id)
            ->where('customers.0.company_name', 'PT Sendiri')
            ->where('customers.0.default_payment_terms', 'Net 14')
        );
    } else {
        $response->assertInertia(fn (Assert $page) => $page
            ->has('customers', 2)
            ->where('customers.0.id', $otherCustomer->id)
            ->where('customers.1.id', $ownCustomer->id)
        );
    }
})->with(['sales_executive', 'sales_manager', 'admin', 'sales_admin']);

test('director and finance are forbidden from creating quotations', function (string $role) {
    $actor = quotationCreateActor($role);
    $customer = Customer::factory()->create();

    $this->actingAs($actor)
        ->get(route('quotations.create'))
        ->assertForbidden();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer))
        ->assertForbidden();

    expect(Quotation::count())->toBe(0);
})->with(['director', 'finance']);

test('users without role cannot create quotations', function () {
    $user = User::factory()->create();
    $customer = Customer::factory()->create();

    $this->actingAs($user)
        ->get(route('quotations.create'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('quotations.store'), quotationCreatePayload($customer))
        ->assertForbidden();
});

test('sales executive creates a draft with generated number, server totals, snapshot item, and created log', function () {
    $actor = quotationCreateActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $actor->id]);

    $response = $this->actingAs($actor)->post(route('quotations.store'), quotationCreatePayload($customer, [
        'quotation_number' => 'QT/1999/01/9999',
        'status' => 'approved',
        'created_by' => 999,
        'revision_number' => 9,
        'is_latest' => false,
        'tax_rate' => 0,
        'subtotal' => 1,
        'dpp_amount' => 1,
        'tax_amount' => 1,
        'grand_total' => 1,
        'items' => [
            [
                'product_id' => null,
                'item_name' => 'Jasa Konsultasi',
                'description' => 'Konsultasi implementasi',
                'unit' => 'mandays',
                'quantity' => '2',
                'unit_price' => '500000',
                'discount_type' => 'percentage',
                'discount_value' => 99,
                'line_total' => 1,
                'is_taxable' => true,
            ],
            [
                'item_name' => 'Pengiriman',
                'unit' => 'paket',
                'quantity' => '1',
                'unit_price' => '150000',
                'is_taxable' => false,
            ],
        ],
    ]));

    $quotation = Quotation::query()->sole();

    $response->assertRedirect(route('quotations.show', $quotation));

    expect($quotation->uuid)->not->toBeEmpty()
        ->and($quotation->quotation_number)->toBe('QT/2026/12/0001')
        ->and($quotation->customer_id)->toBe($customer->id)
        ->and($quotation->created_by)->toBe($actor->id)
        ->and($quotation->status)->toBe(QuotationStatus::Draft)
        ->and($quotation->revision_number)->toBe(0)
        ->and($quotation->is_latest)->toBeTrue()
        ->and($quotation->payment_terms)->toBe('Net 30')
        ->and($quotation->terms_and_conditions)->toBe('Harga belum termasuk ongkir.')
        ->and($quotation->tax_rate)->toBe('11.00')
        ->and($quotation->subtotal)->toBe('1150000.0000')
        ->and($quotation->discount_type)->toBe('fixed')
        ->and($quotation->discount_value)->toBe('0.0000')
        ->and($quotation->discount_amount)->toBe('0.0000')
        ->and($quotation->dpp_amount)->toBe('1000000.0000')
        ->and($quotation->tax_amount)->toBe('110000.0000')
        ->and($quotation->grand_total)->toBe('1260000.0000');

    $items = $quotation->items()->orderBy('sort_order')->get();

    expect($items)->toHaveCount(2)
        ->and($items[0]->product_id)->toBeNull()
        ->and($items[0]->sort_order)->toBe(1)
        ->and($items[0]->item_name)->toBe('Jasa Konsultasi')
        ->and($items[0]->description)->toBe('Konsultasi implementasi')
        ->and($items[0]->unit)->toBe('mandays')
        ->and($items[0]->quantity)->toBe('2.00')
        ->and($items[0]->unit_price)->toBe('500000.0000')
        ->and($items[0]->discount_type)->toBe('fixed')
        ->and($items[0]->discount_value)->toBe('0.0000')
        ->and($items[0]->discount_amount)->toBe('0.0000')
        ->and($items[0]->is_taxable)->toBeTrue()
        ->and($items[0]->line_total)->toBe('1000000.0000')
        ->and($items[1]->product_id)->toBeNull()
        ->and($items[1]->sort_order)->toBe(2)
        ->and($items[1]->item_name)->toBe('Pengiriman')
        ->and($items[1]->description)->toBeNull()
        ->and($items[1]->is_taxable)->toBeFalse()
        ->and($items[1]->line_total)->toBe('150000.0000');

    $log = QuotationLog::query()->sole();

    expect($log->quotation_id)->toBe($quotation->id)
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->action)->toBe('created')
        ->and($log->ip_address)->toBe('127.0.0.1');
});

test('every role with create permission can create a draft', function (string $role) {
    $actor = quotationCreateActor($role);
    $customer = Customer::factory()->create([
        'sales_owner_id' => $role === 'sales_executive' ? $actor->id : quotationCreateActor('sales_executive')->id,
    ]);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer))
        ->assertRedirect();

    expect(Quotation::query()->sole()->created_by)->toBe($actor->id);
})->with(['sales_executive', 'sales_manager', 'admin', 'sales_admin']);

test('quotation number uses quotation_date period and resets for a new period', function () {
    $actor = quotationCreateActor('sales_manager');
    $customer = Customer::factory()->create();

    $this->actingAs($actor)->post(route('quotations.store'), quotationCreatePayload($customer, [
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
    ]))->assertRedirect();

    $this->actingAs($actor)->post(route('quotations.store'), quotationCreatePayload($customer, [
        'quotation_date' => '2026-12-21',
        'valid_until' => '2027-01-19',
    ]))->assertRedirect();

    $this->actingAs($actor)->post(route('quotations.store'), quotationCreatePayload($customer, [
        'quotation_date' => '2026-11-30',
        'valid_until' => '2026-12-30',
    ]))->assertRedirect();

    $this->actingAs($actor)->post(route('quotations.store'), quotationCreatePayload($customer, [
        'quotation_date' => '2027-01-01',
        'valid_until' => '2027-01-31',
    ]))->assertRedirect();

    expect(Quotation::query()->orderBy('id')->pluck('quotation_number')->all())->toBe([
        'QT/2026/12/0001',
        'QT/2026/12/0002',
        'QT/2026/11/0001',
        'QT/2027/01/0001',
    ]);
});

test('rolling back a transaction does not consume a document number', function () {
    $generator = app(DocumentNumberGenerator::class);

    try {
        DB::transaction(function () use ($generator) {
            expect($generator->next('QT', 2026, 12))->toBe('QT/2026/12/0001');

            throw new RuntimeException('Simulated failure');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect(DocumentSequence::query()->count())->toBe(0);

    $actor = quotationCreateActor('sales_manager');
    $customer = Customer::factory()->create();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer))
        ->assertRedirect();

    expect(Quotation::query()->sole()->quotation_number)->toBe('QT/2026/12/0001');
});

test('rolling back a failed store request does not consume a document number', function () {
    $actor = quotationCreateActor('sales_manager');
    $customer = Customer::factory()->create();
    $event = 'eloquent.creating: '.QuotationItem::class;

    Event::listen($event, function () {
        throw new RuntimeException('Simulated failure');
    });

    try {
        $this->actingAs($actor)
            ->post(route('quotations.store'), quotationCreatePayload($customer))
            ->assertStatus(500);
    } finally {
        Event::forget($event);
    }

    expect(Quotation::query()->count())->toBe(0)
        ->and(QuotationItem::query()->count())->toBe(0)
        ->and(QuotationLog::query()->count())->toBe(0)
        ->and(DocumentSequence::query()->count())->toBe(0);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer))
        ->assertRedirect();

    expect(Quotation::query()->sole()->quotation_number)->toBe('QT/2026/12/0001');
});

test('tax rate is copied from the company profile at creation', function () {
    $this->profile->update(['default_tax_rate' => 12.5]);

    $actor = quotationCreateActor('sales_manager');
    $customer = Customer::factory()->create();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer))
        ->assertRedirect();

    $this->profile->update(['default_tax_rate' => 5]);

    $quotation = Quotation::query()->sole();

    expect($quotation->tax_rate)->toBe('12.50')
        ->and($quotation->tax_amount)->toBe('125000.0000')
        ->and($quotation->grand_total)->toBe('1125000.0000');
});

test('header validation rejects invalid dates, reversed validity, missing payment terms, and invalid customers', function () {
    $actor = quotationCreateActor('sales_executive');
    $other = quotationCreateActor('sales_executive');
    $own = Customer::factory()->create(['sales_owner_id' => $actor->id]);
    $foreign = Customer::factory()->create(['sales_owner_id' => $other->id]);
    $deleted = Customer::factory()->create(['sales_owner_id' => $actor->id]);
    $deleted->delete();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($own, [
            'customer_id' => '',
            'quotation_date' => 'not-a-date',
            'valid_until' => '2026-01-01',
            'payment_terms' => '',
        ]))
        ->assertSessionHasErrors(['customer_id', 'quotation_date', 'valid_until', 'payment_terms']);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($own, [
            'quotation_date' => '2026-12-20',
            'valid_until' => '2026-12-19',
        ]))
        ->assertSessionHasErrors('valid_until');

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($own, [
            'quotation_date' => '2026-02-30',
        ]))
        ->assertSessionHasErrors('quotation_date');

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($foreign))
        ->assertSessionHasErrors('customer_id');

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($deleted))
        ->assertSessionHasErrors('customer_id');

    expect(Quotation::count())->toBe(0);
});

test('sales manager and admin may create using any non-deleted customer', function (string $role) {
    $actor = quotationCreateActor($role);
    $customer = Customer::factory()->create([
        'sales_owner_id' => quotationCreateActor('sales_executive')->id,
    ]);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer))
        ->assertRedirect();

    expect(Quotation::query()->sole()->customer_id)->toBe($customer->id);
})->with(['sales_manager', 'admin']);

test('item validation rejects missing fields and invalid numeric values', function () {
    $actor = quotationCreateActor('sales_manager');
    $customer = Customer::factory()->create();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer, ['items' => []]))
        ->assertSessionHasErrors('items');

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer, [
            'items' => [
                [
                    'item_name' => '',
                    'unit' => '',
                    'quantity' => '0',
                    'unit_price' => '-1',
                    'is_taxable' => 'not-boolean',
                ],
            ],
        ]))
        ->assertSessionHasErrors([
            'items.0.item_name',
            'items.0.unit',
            'items.0.quantity',
            'items.0.unit_price',
            'items.0.is_taxable',
        ]);

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer, [
            'items' => [
                [
                    'item_name' => 'Jasa',
                    'unit' => 'unit',
                    'quantity' => '1.234',
                    'unit_price' => '1000',
                    'is_taxable' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors('items.0.quantity');

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer, [
            'items' => [
                [
                    'item_name' => 'Jasa',
                    'unit' => 'unit',
                    'quantity' => '1',
                    'unit_price' => '1000.00001',
                    'is_taxable' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors('items.0.unit_price');

    expect(Quotation::count())->toBe(0)
        ->and(QuotationItem::count())->toBe(0);
});

test('terms and conditions are optional and server rounds half-up using BCMath', function () {
    $actor = quotationCreateActor('sales_manager');
    $customer = Customer::factory()->create();

    $this->actingAs($actor)
        ->post(route('quotations.store'), quotationCreatePayload($customer, [
            'terms_and_conditions' => null,
            'items' => [
                [
                    'item_name' => 'Item Pecahan',
                    'unit' => 'unit',
                    'quantity' => '1.5',
                    'unit_price' => '333333.3333',
                    'is_taxable' => true,
                ],
            ],
        ]))
        ->assertRedirect();

    $quotation = Quotation::query()->sole();
    $item = $quotation->items()->sole();

    expect($quotation->terms_and_conditions)->toBeNull()
        ->and($item->line_total)->toBe('500000.0000')
        ->and($quotation->subtotal)->toBe('500000.0000')
        ->and($quotation->dpp_amount)->toBe('500000.0000')
        ->and($quotation->tax_amount)->toBe('55000.0000')
        ->and($quotation->grand_total)->toBe('555000.0000');
});

test('quotation list exposes create permission flag', function () {
    foreach (['sales_executive', 'sales_manager', 'admin', 'sales_admin'] as $role) {
        $this->actingAs(quotationCreateActor($role))
            ->get(route('quotations.index'))
            ->assertInertia(fn (Assert $page) => $page->where('canCreateQuotations', true));
    }

    foreach (['director', 'finance'] as $role) {
        $this->actingAs(quotationCreateActor($role))
            ->get(route('quotations.index'))
            ->assertInertia(fn (Assert $page) => $page->where('canCreateQuotations', false));
    }
});
