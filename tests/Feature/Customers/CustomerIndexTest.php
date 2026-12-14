<?php

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function customerUserWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('sales executive only sees customers they own', function () {
    $sales = customerUserWithRole('sales_executive');
    $other = customerUserWithRole('sales_executive');

    Customer::factory()->create([
        'sales_owner_id' => $sales->id,
        'company_name' => 'PT Milik Sendiri',
        'pic_name' => 'Budi',
        'phone' => '+62 811 1111 1111',
        'default_payment_terms' => 'Net 30',
    ]);
    Customer::factory()->create([
        'sales_owner_id' => $other->id,
        'company_name' => 'PT Milik Orang Lain',
    ]);

    $this->actingAs($sales)
        ->get(route('customers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/index')
            ->has('customers', 1)
            ->where('customers.0.company_name', 'PT Milik Sendiri')
            ->where('customers.0.pic_name', 'Budi')
            ->where('customers.0.phone', '+62 811 1111 1111')
            ->where('customers.0.default_payment_terms', 'Net 30')
            ->where('customers.0.sales_owner', $sales->name)
        );
});

test('roles with view-all permission see every customer', function (string $role) {
    $viewer = customerUserWithRole($role);
    $owner = customerUserWithRole('sales_executive');

    Customer::factory()->create(['sales_owner_id' => $owner->id]);
    Customer::factory()->create(['sales_owner_id' => $viewer->id]);

    $this->actingAs($viewer)
        ->get(route('customers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('customers', 2));
})->with(['sales_manager', 'admin', 'director', 'finance', 'sales_admin']);

test('search filters by company name without widening ownership scope', function () {
    $sales = customerUserWithRole('sales_executive');
    $other = customerUserWithRole('sales_executive');

    Customer::factory()->create([
        'sales_owner_id' => $sales->id,
        'company_name' => 'PT Maju Jaya',
    ]);
    Customer::factory()->create([
        'sales_owner_id' => $sales->id,
        'company_name' => 'PT Mundur Sejahtera',
    ]);
    Customer::factory()->create([
        'sales_owner_id' => $other->id,
        'company_name' => 'PT Maju Orang Lain',
    ]);

    $this->actingAs($sales)
        ->get(route('customers.index', ['q' => 'Maju']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('customers', 1)
            ->where('customers.0.company_name', 'PT Maju Jaya')
            ->where('filters.q', 'Maju')
        );
});

test('users without customer view permission are forbidden', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('customers.index'))
        ->assertForbidden();
});
