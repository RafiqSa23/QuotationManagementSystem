<?php

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('seeding creates the six canonical roles', function () {
    expect(Role::orderBy('name')->pluck('name')->all())->toEqual([
        'admin', 'director', 'finance', 'sales_admin', 'sales_executive', 'sales_manager',
    ]);
});

test('permissions are mapped to each role per the matrix', function () {
    $executive = Role::findByName('sales_executive', 'web');
    $manager = Role::findByName('sales_manager', 'web');
    $admin = Role::findByName('admin', 'web');

    expect($executive->hasPermissionTo('products.view_cost'))->toBeFalse()
        ->and($executive->hasPermissionTo('quotations.approve'))->toBeFalse()
        ->and($manager->hasPermissionTo('products.view_cost'))->toBeTrue()
        ->and($manager->hasPermissionTo('quotations.approve'))->toBeTrue()
        ->and($admin->hasPermissionTo('users.manage'))->toBeTrue()
        ->and($manager->hasPermissionTo('users.manage'))->toBeFalse();
});

test('a user can only hold a single role', function () {
    $user = User::factory()->create();
    $user->assignRole('sales_executive');
    $user->assignRole('sales_executive'); // idempotent re-assignment is fine

    expect(fn () => $user->assignRole('admin'))
        ->toThrow(InvalidArgumentException::class);

    expect($user->fresh()->getRoleNames()->all())->toBe(['sales_executive']);
});

test('cost_price is only visible to manager, admin, director and finance', function () {
    $product = Product::factory()->create();

    foreach (['sales_manager', 'admin', 'director', 'finance'] as $role) {
        $user = User::factory()->create();
        $user->assignRole($role);

        expect($product->canViewCostPrice($user))->toBeTrue();
    }

    foreach (['sales_executive', 'sales_admin'] as $role) {
        $user = User::factory()->create();
        $user->assignRole($role);

        expect($product->canViewCostPrice($user))->toBeFalse();
    }
});

test('admin is created from configured credentials with the admin role', function () {
    config([
        'app.admin.email' => 'boss@qms.test',
        'app.admin.password' => 'secret-password',
    ]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'boss@qms.test')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->is_active)->toBeTrue()
        ->and($admin->hasRole('admin'))->toBeTrue();
});

test('seeding stops with a clear message when the admin password is missing', function () {
    config(['app.admin.password' => null]);

    expect(fn () => $this->seed(DatabaseSeeder::class))
        ->toThrow(RuntimeException::class, 'ADMIN_PASSWORD');
});
