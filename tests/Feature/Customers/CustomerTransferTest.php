<?php

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function transferActor(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('sales manager and admin can transfer a customer to another active sales user', function (string $role) {
    $manager = transferActor($role);
    $oldOwner = transferActor('sales_executive');
    $newOwner = transferActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $oldOwner->id]);

    $this->actingAs($manager)
        ->patch(route('customers.transfer', $customer), ['sales_owner_id' => $newOwner->id])
        ->assertRedirect(route('customers.index'));

    expect($customer->refresh()->sales_owner_id)->toBe($newOwner->id);
})->with(['sales_manager', 'admin']);

test('transferring a customer moves it between sales executive lists', function () {
    $manager = transferActor('sales_manager');
    $oldOwner = transferActor('sales_executive');
    $newOwner = transferActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $oldOwner->id]);

    $this->actingAs($manager)
        ->patch(route('customers.transfer', $customer), ['sales_owner_id' => $newOwner->id])
        ->assertRedirect(route('customers.index'));

    $this->actingAs($oldOwner)
        ->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page->has('customers', 0));

    $this->actingAs($newOwner)
        ->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('customers', 1)
            ->where('customers.0.id', $customer->id)
        );
});

test('sales executive and roles without transfer permission cannot transfer ownership', function (string $role) {
    $actor = transferActor($role);
    $owner = $role === 'sales_executive' ? $actor : transferActor('sales_executive');
    $target = transferActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);

    $this->actingAs($actor)
        ->patch(route('customers.transfer', $customer), ['sales_owner_id' => $target->id])
        ->assertForbidden();

    expect($customer->refresh()->sales_owner_id)->toBe($owner->id);
})->with(['sales_executive', 'director', 'finance', 'sales_admin']);

test('ownership cannot move to inactive users or non-sales roles', function () {
    $manager = transferActor('sales_manager');
    $owner = transferActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);

    $inactiveSales = transferActor('sales_executive');
    $inactiveSales->update(['is_active' => false]);
    $director = transferActor('director');

    $this->actingAs($manager)
        ->patch(route('customers.transfer', $customer), ['sales_owner_id' => $inactiveSales->id])
        ->assertSessionHasErrors('sales_owner_id');

    $this->actingAs($manager)
        ->patch(route('customers.transfer', $customer), ['sales_owner_id' => $director->id])
        ->assertSessionHasErrors('sales_owner_id');

    expect($customer->refresh()->sales_owner_id)->toBe($owner->id);
});

test('customer index shares the transfer flag for managers only', function () {
    $manager = transferActor('sales_manager');
    $sales = transferActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $sales->id]);

    $this->actingAs($manager)
        ->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canTransferCustomers', true)
            ->where('customers.0.id', $customer->id)
        );

    $this->actingAs($sales)
        ->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page->where('canTransferCustomers', false));
});
