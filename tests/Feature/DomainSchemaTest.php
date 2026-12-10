<?php

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use Illuminate\Database\UniqueConstraintViolationException;

it('persists a quotation with its relations', function () {
    $quotation = Quotation::factory()->create();
    QuotationItem::factory()->create(['quotation_id' => $quotation->id]);

    expect($quotation->status)->toBe(QuotationStatus::Draft)
        ->and($quotation->customer)->toBeInstanceOf(Customer::class)
        ->and($quotation->creator->id)->toBe($quotation->created_by)
        ->and($quotation->items)->toHaveCount(1)
        ->and($quotation->customer->salesOwner->id)->toBe($quotation->customer->sales_owner_id);
});

it('allows a soft deleted product sku to be reused', function () {
    Product::factory()->create(['sku' => 'SKU-1'])->delete();

    expect(Product::factory()->create(['sku' => 'SKU-1'])->exists)->toBeTrue();
});

it('rejects a duplicate product sku', function () {
    Product::factory()->create(['sku' => 'SKU-2']);

    expect(fn () => Product::factory()->create(['sku' => 'SKU-2']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a duplicate quotation number', function () {
    $quotation = Quotation::factory()->create();

    expect(fn () => Quotation::factory()->create(['quotation_number' => $quotation->quotation_number]))
        ->toThrow(UniqueConstraintViolationException::class);
});
