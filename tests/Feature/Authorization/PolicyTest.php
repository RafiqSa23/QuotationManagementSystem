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

test('only owner, manager and admin can manage customers', function () {
    $owner = userWithRole('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);

    expect($owner->can('update', $customer))->toBeTrue()
        ->and($owner->can('delete', $customer))->toBeTrue()
        ->and(userWithRole('sales_manager')->can('update', $customer))->toBeTrue()
        ->and(userWithRole('sales_manager')->can('delete', $customer))->toBeTrue()
        ->and(userWithRole('admin')->can('update', $customer))->toBeTrue()
        ->and(userWithRole('director')->can('update', $customer))->toBeFalse()
        ->and(userWithRole('finance')->can('delete', $customer))->toBeFalse();
});

test('only manager and admin can transfer customer ownership', function () {
    expect(userWithRole('admin')->can('transfer', Customer::class))->toBeTrue()
        ->and(userWithRole('sales_manager')->can('transfer', Customer::class))->toBeTrue()
        ->and(userWithRole('sales_executive')->can('transfer', Customer::class))->toBeFalse();
});

test('sales executive can only view quotations they created', function () {
    $creator = userWithRole('sales_executive');
    $other = userWithRole('sales_executive');
    $quotation = Quotation::factory()->create(['created_by' => $creator->id]);

    expect($creator->can('view', $quotation))->toBeTrue()
        ->and($other->can('view', $quotation))->toBeFalse()
        ->and(userWithRole('sales_manager')->can('view', $quotation))->toBeTrue()
        ->and(userWithRole('director')->can('view', $quotation))->toBeTrue();
});

test('sales admin can manage only their own draft quotations', function () {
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
        ->and($salesAdmin->can('update', $draft))->toBeTrue()
        ->and($salesAdmin->can('update', $submitted))->toBeFalse();
});

test('only manager and admin can approve a submitted quotation in the MVP', function () {
    $quotation = Quotation::factory()->create(['status' => QuotationStatus::Submitted]);

    expect(userWithRole('sales_manager')->can('approve', $quotation))->toBeTrue()
        ->and(userWithRole('admin')->can('approve', $quotation))->toBeTrue()
        ->and(userWithRole('director')->can('approve', $quotation))->toBeFalse()
        ->and(userWithRole('sales_executive')->can('approve', $quotation))->toBeFalse()
        ->and(userWithRole('finance')->can('approve', $quotation))->toBeFalse();
});
