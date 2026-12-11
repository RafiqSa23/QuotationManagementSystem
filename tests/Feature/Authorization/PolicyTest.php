<?php

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function userWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('sales executive can only view their own customers', function () {
    $owner = userWithRole('sales_executive');
    $other = userWithRole('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);

    expect($owner->can('view', $customer))->toBeTrue()
        ->and($other->can('view', $customer))->toBeFalse();
});

test('manager, admin, director, finance and sales admin can view all customers', function () {
    $owner = userWithRole('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);

    foreach (['sales_manager', 'admin', 'director', 'finance', 'sales_admin'] as $role) {
        expect(userWithRole($role)->can('view', $customer))->toBeTrue();
    }
});

test('only manager, admin and director can delete customers', function () {
    $customer = Customer::factory()->create();

    expect(userWithRole('admin')->can('delete', $customer))->toBeTrue()
        ->and(userWithRole('sales_manager')->can('delete', $customer))->toBeFalse()
        ->and(userWithRole('sales_executive')->can('delete', $customer))->toBeFalse();
});

test('sales executive can only view quotations they created', function () {
    $creator = userWithRole('sales_executive');
    $other = userWithRole('sales_executive');
    $quotation = Quotation::factory()->create(['created_by' => $creator->id]);

    expect($creator->can('view', $quotation))->toBeTrue()
        ->and($other->can('view', $quotation))->toBeFalse()
        ->and(userWithRole('sales_manager')->can('view', $quotation))->toBeTrue();
});

test('sales admin can only view their own draft quotations', function () {
    $salesAdmin = userWithRole('sales_admin');
    $draft = Quotation::factory()->create([
        'created_by' => $salesAdmin->id,
        'status' => QuotationStatus::Draft,
    ]);
    $submitted = Quotation::factory()->create([
        'created_by' => $salesAdmin->id,
        'status' => QuotationStatus::Submitted,
    ]);

    expect($salesAdmin->can('view', $draft))->toBeTrue()
        ->and($salesAdmin->can('view', $submitted))->toBeFalse();
});

test('only manager, admin and director can approve a submitted quotation', function () {
    $quotation = Quotation::factory()->create(['status' => QuotationStatus::Submitted]);

    expect(userWithRole('sales_manager')->can('approve', $quotation))->toBeTrue()
        ->and(userWithRole('admin')->can('approve', $quotation))->toBeTrue()
        ->and(userWithRole('director')->can('approve', $quotation))->toBeTrue()
        ->and(userWithRole('sales_executive')->can('approve', $quotation))->toBeFalse()
        ->and(userWithRole('finance')->can('approve', $quotation))->toBeFalse();
});
