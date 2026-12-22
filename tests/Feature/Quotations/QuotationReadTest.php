<?php

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function quotationUserWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('sales executive and sales admin only see quotations they created', function (string $role) {
    $owner = quotationUserWithRole($role);
    $other = quotationUserWithRole($role);
    $customer = Customer::factory()->create();

    $own = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $owner->id,
        'quotation_number' => 'QT/2026/12/0001',
    ]);
    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $other->id,
        'quotation_number' => 'QT/2026/12/0002',
    ]);

    $this->actingAs($owner)
        ->get(route('quotations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/index')
            ->has('quotations', 1)
            ->where('quotations.0.uuid', $own->uuid)
            ->where('quotations.0.quotation_number', 'QT/2026/12/0001')
        );
})->with(['sales_executive', 'sales_admin']);

test('manager, admin, director, and finance see every quotation', function (string $role) {
    $viewer = quotationUserWithRole($role);
    $other = quotationUserWithRole('sales_executive');
    $customer = Customer::factory()->create();

    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $other->id,
        'quotation_number' => 'QT/2026/12/0001',
    ]);
    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $viewer->id,
        'quotation_number' => 'QT/2026/12/0002',
    ]);

    $this->actingAs($viewer)
        ->get(route('quotations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/index')
            ->has('quotations', 2)
        );
})->with(['sales_manager', 'admin', 'director', 'finance']);

test('quotation list shows newest first with display fields and an empty state', function () {
    $viewer = quotationUserWithRole('sales_manager');
    $customer = Customer::factory()->create(['company_name' => 'PT Contoh Jaya']);

    $older = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $viewer->id,
        'quotation_number' => 'QT/2026/12/0001',
        'quotation_date' => '2026-12-01',
        'status' => QuotationStatus::Draft,
        'grand_total' => '1000000.0000',
    ]);
    $older->forceFill(['created_at' => Carbon::parse('2026-12-01 09:00:00')])->save();

    $newer = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $viewer->id,
        'quotation_number' => 'QT/2026/12/0002',
        'quotation_date' => '2026-12-20',
        'status' => QuotationStatus::Sent,
        'grand_total' => '2250000.0000',
    ]);
    $newer->forceFill(['created_at' => Carbon::parse('2026-12-20 09:00:00')])->save();

    $this->actingAs($viewer)
        ->get(route('quotations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/index')
            ->has('quotations', 2)
            ->where('quotations.0.uuid', $newer->uuid)
            ->where('quotations.0.quotation_number', 'QT/2026/12/0002')
            ->where('quotations.0.customer.company_name', 'PT Contoh Jaya')
            ->where('quotations.0.quotation_date', '2026-12-20')
            ->where('quotations.0.status', 'sent')
            ->where('quotations.0.status_label', 'Sent')
            ->where('quotations.0.grand_total', '2250000.0000')
            ->where('quotations.1.uuid', $older->uuid)
        );

    Quotation::query()->delete();

    $this->actingAs($viewer)
        ->get(route('quotations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/index')
            ->has('quotations', 0)
        );
});

test('quotation detail shows header, snapshot items, and stored totals without cost price', function () {
    $viewer = quotationUserWithRole('sales_manager');
    $customer = Customer::factory()->create([
        'company_name' => 'PT Penerima',
        'pic_name' => 'Siti',
        'pic_title' => 'Manager',
        'email' => 'siti@example.test',
        'phone' => '+62 812 0000 0000',
        'npwp' => '01.234.567.8-901.000',
        'billing_address' => 'Jl. Contoh No. 1',
    ]);
    $product = Product::factory()->create([
        'name' => 'Produk Rahasia',
        'cost_price' => '123456.0000',
    ]);
    $quotation = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $viewer->id,
        'quotation_number' => 'QT/2026/12/0007',
        'status' => QuotationStatus::Submitted,
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
        'payment_terms' => 'Net 30',
        'terms_and_conditions' => 'Harga belum termasuk ongkir.',
        'subtotal' => '1500000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '150000.0000',
        'discount_amount' => '150000.0000',
        'dpp_amount' => '900000.0000',
        'tax_rate' => '11.00',
        'tax_amount' => '99000.0000',
        'grand_total' => '1350000.0000',
    ]);

    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => $product->id,
        'sort_order' => 2,
        'item_name' => 'Item Kedua',
        'unit' => 'paket',
        'quantity' => '1.00',
        'unit_price' => '500000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => false,
        'line_total' => '500000.0000',
    ]);
    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => $product->id,
        'sort_order' => 1,
        'item_name' => 'Item Pertama',
        'description' => 'Deskripsi snapshot',
        'unit' => 'pcs',
        'quantity' => '2.00',
        'unit_price' => '500000.0000',
        'discount_type' => 'percentage',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => true,
        'line_total' => '1000000.0000',
    ]);

    $this->actingAs($viewer)
        ->get(route('quotations.show', ['quotation' => $quotation->uuid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/show')
            ->where('quotation.uuid', $quotation->uuid)
            ->where('quotation.quotation_number', 'QT/2026/12/0007')
            ->where('quotation.status', 'submitted')
            ->where('quotation.status_label', 'Submitted')
            ->where('quotation.quotation_date', '2026-12-20')
            ->where('quotation.valid_until', '2027-01-19')
            ->where('quotation.payment_terms', 'Net 30')
            ->where('quotation.terms_and_conditions', 'Harga belum termasuk ongkir.')
            ->where('quotation.customer.company_name', 'PT Penerima')
            ->where('quotation.customer.pic_name', 'Siti')
            ->where('quotation.customer.billing_address', 'Jl. Contoh No. 1')
            ->where('quotation.subtotal', '1500000.0000')
            ->where('quotation.discount_amount', '150000.0000')
            ->where('quotation.dpp_amount', '900000.0000')
            ->where('quotation.tax_rate', '11.00')
            ->where('quotation.tax_amount', '99000.0000')
            ->where('quotation.grand_total', '1350000.0000')
            ->has('quotation.items', 2)
            ->where('quotation.items.0.item_name', 'Item Pertama')
            ->where('quotation.items.0.description', 'Deskripsi snapshot')
            ->where('quotation.items.0.product_id', $product->id)
            ->where('quotation.items.0.quantity', '2.00')
            ->where('quotation.items.0.unit_price', '500000.0000')
            ->where('quotation.items.0.discount_type', 'percentage')
            ->where('quotation.items.0.discount_amount', '0.0000')
            ->where('quotation.items.0.is_taxable', true)
            ->where('quotation.items.0.line_total', '1000000.0000')
            ->where('quotation.items.1.item_name', 'Item Kedua')
            ->where('quotation.items.1.is_taxable', false)
            ->missing('quotation.items.0.cost_price')
            ->missing('quotation.items.1.cost_price')
        );
});

test('each role can view detail of a quotation they are allowed to see', function (string $role, bool $owner) {
    $viewer = quotationUserWithRole($role);
    $creator = $owner ? $viewer : quotationUserWithRole('sales_executive');
    $quotation = Quotation::factory()->create([
        'created_by' => $creator->id,
        'quotation_number' => 'QT/2026/12/0009',
    ]);

    $this->actingAs($viewer)
        ->get(route('quotations.show', ['quotation' => $quotation->uuid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/show')
            ->where('quotation.uuid', $quotation->uuid)
        );
})->with([
    ['sales_executive', true],
    ['sales_manager', false],
    ['admin', false],
    ['director', false],
    ['finance', false],
    ['sales_admin', true],
]);

test('sales executive and sales admin cannot view another user quotation detail', function (string $role) {
    $viewer = quotationUserWithRole($role);
    $other = quotationUserWithRole('sales_executive');
    $quotation = Quotation::factory()->create(['created_by' => $other->id]);

    $this->actingAs($viewer)
        ->get(route('quotations.show', ['quotation' => $quotation->uuid]))
        ->assertForbidden();
})->with(['sales_executive', 'sales_admin']);

test('users without quotation view permission are forbidden from list and detail', function () {
    $user = User::factory()->create();
    $quotation = Quotation::factory()->create();

    $this->actingAs($user)
        ->get(route('quotations.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('quotations.show', ['quotation' => $quotation->uuid]))
        ->assertForbidden();
});

test('quotation detail resolves by uuid and rejects numeric id', function () {
    $viewer = quotationUserWithRole('sales_manager');
    $quotation = Quotation::factory()->create(['created_by' => $viewer->id]);

    $this->actingAs($viewer)
        ->get('/quotations/'.$quotation->id)
        ->assertNotFound();
});

test('quotation list and detail still show a soft-deleted customer', function () {
    $viewer = quotationUserWithRole('sales_manager');
    $customer = Customer::factory()->create(['company_name' => 'PT Lama']);
    $quotation = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $viewer->id,
    ]);
    $customer->delete();

    $this->actingAs($viewer)
        ->get(route('quotations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quotations.0.customer.company_name', 'PT Lama')
        );

    $this->actingAs($viewer)
        ->get(route('quotations.show', ['quotation' => $quotation->uuid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quotation.customer.company_name', 'PT Lama')
        );
});

test('the quotation menu flag follows quotation view permission', function () {
    foreach (['sales_executive', 'sales_manager', 'admin', 'director', 'finance', 'sales_admin'] as $role) {
        $this->actingAs(quotationUserWithRole($role))
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.canViewQuotations', true));
    }

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.canViewQuotations', false));
});
