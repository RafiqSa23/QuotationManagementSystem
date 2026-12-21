<?php

use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function productActor(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function productPayload(array $overrides = []): array
{
    return [
        'sku' => 'GD-0100',
        'name' => 'Kertas A4 80gsm',
        'description' => 'Satu rim',
        'type' => 'goods',
        'unit' => 'paket',
        'base_price' => '125000',
        'cost_price' => '95000',
        'is_taxable' => true,
        'is_active' => true,
        ...$overrides,
    ];
}

test('sales manager and admin can create a product and see it in the catalog', function (string $role) {
    $actor = productActor($role);

    $this->actingAs($actor)
        ->post(route('products.store'), productPayload())
        ->assertRedirect(route('products.index'));

    $product = Product::query()->where('sku', 'GD-0100')->sole();

    expect($product->name)->toBe('Kertas A4 80gsm')
        ->and($product->cost_price)->toBe('95000.0000');

    $this->actingAs($actor)
        ->get(route('products.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.id', $product->id)
            ->where('products.0.sku', 'GD-0100')
            ->where('products.0.description', 'Satu rim')
            ->where('products.0.cost_price', '95000.0000')
            ->where('canManageProducts', true)
        );
})->with(['sales_manager', 'admin']);

test('creating a product validates required fields, enum options, prices and unique sku', function () {
    $actor = productActor('sales_manager');
    Product::factory()->create(['sku' => 'GD-0100']);

    $this->actingAs($actor)
        ->post(route('products.store'), productPayload([
            'sku' => 'GD-0100',
            'name' => '',
            'type' => 'digital',
            'unit' => 'kilogram',
            'base_price' => '-1',
            'cost_price' => '-1',
        ]))
        ->assertSessionHasErrors([
            'sku',
            'name',
            'type',
            'unit',
            'base_price',
            'cost_price',
        ]);

    $this->actingAs($actor)
        ->post(route('products.store'), ['sku' => ''])
        ->assertSessionHasErrors(['sku', 'name', 'type', 'unit', 'base_price', 'cost_price']);

    $this->actingAs($actor)
        ->post(route('products.store'), productPayload([
            'sku' => 'GD-0200',
            'base_price' => '1000000000000000',
            'is_taxable' => '0',
            'is_active' => '0',
        ]))
        ->assertSessionHasErrors('base_price');

    expect(Product::query()->count())->toBe(1);
});

test('a product can be updated', function () {
    $actor = productActor('sales_manager');
    $product = Product::factory()->create([
        'sku' => 'GD-0100',
        'name' => 'Nama Lama',
        'base_price' => '100000.0000',
        'cost_price' => '80000.0000',
    ]);

    $this->actingAs($actor)
        ->patch(route('products.update', $product), productPayload([
            'sku' => 'GD-0100',
            'name' => 'Nama Baru',
            'base_price' => '150000',
            'cost_price' => '110000',
        ]))
        ->assertRedirect(route('products.index'));

    $product->refresh();

    expect($product->name)->toBe('Nama Baru')
        ->and($product->base_price)->toBe('150000.0000')
        ->and($product->cost_price)->toBe('110000.0000');
});

test('deactivating a product keeps it in the list marked inactive', function () {
    $actor = productActor('sales_manager');
    $product = Product::factory()->create(['sku' => 'GD-0100', 'is_active' => true]);

    $this->actingAs($actor)
        ->patch(route('products.update', $product), productPayload([
            'is_active' => false,
        ]))
        ->assertRedirect(route('products.index'));

    expect($product->refresh()->is_active)->toBeFalse();

    $this->actingAs($actor)
        ->get(route('products.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.is_active', false)
        );

    $this->actingAs($actor)
        ->get(route('products.index', ['active' => '1']))
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

test('deleting a product soft deletes it and frees its sku for reuse', function () {
    $actor = productActor('admin');
    $product = Product::factory()->create(['sku' => 'GD-0100']);

    $this->actingAs($actor)
        ->delete(route('products.destroy', $product))
        ->assertRedirect(route('products.index'));

    expect($product->fresh()->trashed())->toBeTrue();

    $this->actingAs($actor)
        ->get(route('products.index'))
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));

    $this->actingAs($actor)
        ->post(route('products.store'), productPayload(['sku' => 'GD-0100']))
        ->assertRedirect(route('products.index'));

    expect(Product::query()->where('sku', 'GD-0100')->count())->toBe(1);
});

test('roles without product manage permission cannot create, update or delete products', function (string $role) {
    $actor = productActor($role);
    $product = Product::factory()->create(['sku' => 'GD-0100', 'name' => 'Asli']);

    $this->actingAs($actor)
        ->post(route('products.store'), productPayload(['sku' => 'GD-0200']))
        ->assertForbidden();

    $this->actingAs($actor)
        ->patch(route('products.update', $product), productPayload(['name' => 'Diubah']))
        ->assertForbidden();

    $this->actingAs($actor)
        ->delete(route('products.destroy', $product))
        ->assertForbidden();

    expect(Product::query()->count())->toBe(1)
        ->and($product->fresh()->name)->toBe('Asli')
        ->and($product->fresh()->trashed())->toBeFalse();
})->with(['sales_executive', 'director', 'finance', 'sales_admin']);
