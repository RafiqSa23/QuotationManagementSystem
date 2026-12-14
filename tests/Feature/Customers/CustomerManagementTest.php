<?php

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function customerManager(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function customerPayload(array $overrides = []): array
{
    return [
        'company_name' => 'PT Contoh Abadi',
        'pic_name' => 'Siti Aminah',
        'pic_title' => 'Purchasing Manager',
        'email' => 'siti@contoh.test',
        'phone' => '+62 812 3456 7890',
        'npwp' => '01.234.567.8-901.000',
        'billing_address' => 'Jl. Merdeka No. 1, Jakarta',
        'default_payment_terms' => 'Net 30',
        ...$overrides,
    ];
}

test('sales executive can create a customer and becomes its owner', function () {
    $sales = customerManager('sales_executive');

    $this->actingAs($sales)
        ->post(route('customers.store'), customerPayload())
        ->assertRedirect(route('customers.index'));

    $customer = Customer::where('company_name', 'PT Contoh Abadi')->first();

    expect($customer)->not->toBeNull()
        ->and($customer->sales_owner_id)->toBe($sales->id)
        ->and($customer->pic_title)->toBe('Purchasing Manager')
        ->and($customer->billing_address)->toBe('Jl. Merdeka No. 1, Jakarta')
        ->and($customer->default_payment_terms)->toBe('Net 30');

    $this->actingAs($sales)
        ->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('customers', 1)
            ->where('customers.0.company_name', 'PT Contoh Abadi')
        );
});

test('sales executive cannot assign a customer to someone else on create', function () {
    $sales = customerManager('sales_executive');
    $other = customerManager('sales_executive');

    $this->actingAs($sales)
        ->post(route('customers.store'), customerPayload(['sales_owner_id' => $other->id]))
        ->assertRedirect(route('customers.index'));

    expect(Customer::firstOrFail()->sales_owner_id)->toBe($sales->id);
});

test('sales manager can create a customer with a chosen owner', function () {
    $manager = customerManager('sales_manager');
    $owner = customerManager('sales_executive');

    $this->actingAs($manager)
        ->post(route('customers.store'), customerPayload(['sales_owner_id' => $owner->id]))
        ->assertRedirect(route('customers.index'));

    expect(Customer::firstOrFail()->sales_owner_id)->toBe($owner->id);
});

test('managers cannot assign a customer owner outside the active sales roles', function () {
    $manager = customerManager('sales_manager');
    $director = customerManager('director');
    $inactiveSales = customerManager('sales_executive');
    $inactiveSales->update(['is_active' => false]);

    $this->actingAs($manager)
        ->post(route('customers.store'), customerPayload(['sales_owner_id' => $director->id]))
        ->assertSessionHasErrors('sales_owner_id');

    $this->actingAs($manager)
        ->post(route('customers.store'), customerPayload(['sales_owner_id' => $inactiveSales->id]))
        ->assertSessionHasErrors('sales_owner_id');

    expect(Customer::count())->toBe(0);
});

test('customer creation validates required fields and email format', function () {
    $sales = customerManager('sales_executive');

    $this->actingAs($sales)
        ->post(route('customers.store'), [
            'company_name' => '',
            'pic_name' => '',
            'email' => 'not-an-email',
            'billing_address' => '',
        ])
        ->assertSessionHasErrors(['company_name', 'pic_name', 'email', 'billing_address']);
});

test('sales executive can update their own customer', function () {
    $sales = customerManager('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $sales->id]);

    $this->actingAs($sales)
        ->patch(route('customers.update', $customer), customerPayload([
            'company_name' => 'PT Nama Baru',
            'email' => 'baru@contoh.test',
        ]))
        ->assertRedirect(route('customers.index'));

    $customer->refresh();

    expect($customer->company_name)->toBe('PT Nama Baru')
        ->and($customer->email)->toBe('baru@contoh.test')
        ->and($customer->sales_owner_id)->toBe($sales->id);
});

test('sales executive cannot update or delete another sales customer', function () {
    $owner = customerManager('sales_executive');
    $intruder = customerManager('sales_executive');
    $customer = Customer::factory()->create([
        'sales_owner_id' => $owner->id,
        'company_name' => 'PT Asli',
    ]);

    $this->actingAs($intruder)
        ->patch(route('customers.update', $customer), customerPayload())
        ->assertForbidden();

    $this->actingAs($intruder)
        ->delete(route('customers.destroy', $customer))
        ->assertForbidden();

    expect($customer->refresh()->company_name)->toBe('PT Asli')
        ->and($customer->deleted_at)->toBeNull();
});

test('sales manager and admin can update and delete any customer', function (string $role) {
    $manager = customerManager($role);
    $owner = customerManager('sales_executive');
    $customer = Customer::factory()->create([
        'sales_owner_id' => $owner->id,
        'company_name' => 'PT Lama',
    ]);

    $this->actingAs($manager)
        ->patch(route('customers.update', $customer), customerPayload([
            'company_name' => 'PT Diubah',
            'sales_owner_id' => $owner->id,
        ]))
        ->assertRedirect(route('customers.index'));

    expect($customer->refresh()->company_name)->toBe('PT Diubah')
        ->and($customer->sales_owner_id)->toBe($owner->id);

    $this->actingAs($manager)
        ->delete(route('customers.destroy', $customer))
        ->assertRedirect(route('customers.index'));

    $this->assertSoftDeleted('customers', ['id' => $customer->id]);
})->with(['sales_manager', 'admin']);

test('deleted customers disappear from the list while the row remains soft deleted', function () {
    $sales = customerManager('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $sales->id]);

    $this->actingAs($sales)
        ->delete(route('customers.destroy', $customer))
        ->assertRedirect(route('customers.index'));

    $this->actingAs($sales)
        ->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page->has('customers', 0));

    $this->assertSoftDeleted('customers', ['id' => $customer->id]);
});

test('read-only roles cannot create, update or delete customers', function (string $role) {
    $viewer = customerManager($role);
    $customer = Customer::factory()->create();

    $this->actingAs($viewer)
        ->post(route('customers.store'), customerPayload())
        ->assertForbidden();

    $this->actingAs($viewer)
        ->patch(route('customers.update', $customer), customerPayload())
        ->assertForbidden();

    $this->actingAs($viewer)
        ->delete(route('customers.destroy', $customer))
        ->assertForbidden();
})->with(['director', 'finance', 'sales_admin']);

test('customer index shares complete rows and owner options for managers', function () {
    $manager = customerManager('sales_manager');
    $owner = customerManager('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);

    $this->actingAs($manager)
        ->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('customers.0.id', $customer->id)
            ->where('customers.0.billing_address', $customer->billing_address)
            ->where('customers.0.sales_owner_id', $owner->id)
            ->where('canManageCustomers', true)
            ->where('canChooseOwner', true)
            ->where('owners', fn ($owners) => collect($owners)->contains(
                fn ($row) => $row['id'] === $owner->id,
            ))
        );
});
