<?php

use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function productViewer(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('every role with product view permission sees the catalog', function (string $role) {
    $viewer = productViewer($role);
    $product = Product::factory()->create([
        'sku' => 'GD-0001',
        'name' => 'Kertas A4',
        'type' => 'goods',
        'unit' => 'paket',
        'base_price' => '125000.0000',
        'is_taxable' => true,
        'is_active' => true,
    ]);

    $this->actingAs($viewer)
        ->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->has('products', 1)
            ->where('products.0.id', $product->id)
            ->where('products.0.sku', 'GD-0001')
            ->where('products.0.name', 'Kertas A4')
            ->where('products.0.type', 'goods')
            ->where('products.0.unit', 'paket')
            ->where('products.0.base_price', '125000.0000')
            ->where('products.0.is_taxable', true)
            ->where('products.0.is_active', true)
        );
})->with(['sales_executive', 'sales_manager', 'admin', 'director', 'finance', 'sales_admin']);

test('cost price is only shared with roles allowed to view it', function () {
    $manager = productViewer('sales_manager');
    Product::factory()->create(['cost_price' => '75000.0000']);

    $this->actingAs($manager)
        ->get(route('products.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.0.cost_price', '75000.0000')
        );
});

test('sales executive and sales admin never receive cost price', function (string $role) {
    $viewer = productViewer($role);
    Product::factory()->create(['cost_price' => '75000.0000']);

    $this->actingAs($viewer)
        ->get(route('products.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('products.0.cost_price')
        );
})->with(['sales_executive', 'sales_admin']);

test('catalog can be searched by sku or name', function () {
    $viewer = productViewer('sales_executive');

    Product::factory()->create(['sku' => 'GD-0001', 'name' => 'Kertas A4']);
    Product::factory()->create(['sku' => 'SV-0002', 'name' => 'Jasa Konsultasi']);

    $this->actingAs($viewer)
        ->get(route('products.index', ['q' => 'Konsul']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.sku', 'SV-0002')
            ->where('filters.q', 'Konsul')
        );

    $this->actingAs($viewer)
        ->get(route('products.index', ['q' => 'GD-0001']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.name', 'Kertas A4')
        );
});

test('catalog can be filtered by active status and excludes deleted products', function () {
    $viewer = productViewer('sales_executive');

    Product::factory()->create(['sku' => 'ACTIVE', 'is_active' => true]);
    Product::factory()->create(['sku' => 'INACTIVE', 'is_active' => false]);
    Product::factory()->create(['sku' => 'DELETED'])->delete();

    $this->actingAs($viewer)
        ->get(route('products.index', ['active' => '1']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.sku', 'ACTIVE')
            ->where('filters.active', '1')
        );

    $this->actingAs($viewer)
        ->get(route('products.index', ['active' => '0']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.sku', 'INACTIVE')
        );

    $this->actingAs($viewer)
        ->get(route('products.index', ['active' => 'all']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 2)
            ->where('filters.active', '')
        );
});

test('search treats percent and underscore as literal characters', function () {
    $viewer = productViewer('sales_executive');

    Product::factory()->create(['sku' => 'GD-0001', 'name' => 'Kertas A4']);
    Product::factory()->create(['sku' => 'GD-0002', 'name' => 'Diskon 100%']);

    $this->actingAs($viewer)
        ->get(route('products.index', ['q' => '%']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.name', 'Diskon 100%')
        );
});

test('users without product view permission are forbidden', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('products.index'))
        ->assertForbidden();
});

test('the product menu flag follows product view permission', function () {
    $this->actingAs(productViewer('sales_executive'))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.canViewProducts', true));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.canViewProducts', false));
});
