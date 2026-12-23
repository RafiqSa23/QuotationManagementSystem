<?php

use App\Services\QuotationCalculatorService;

test('allocates a fixed global discount proportionally across taxable and non-taxable rows', function () {
    $result = (new QuotationCalculatorService)->calculate(
        [
            [
                'quantity' => '1',
                'unit_price' => '1000000',
                'discount_type' => 'fixed',
                'discount_value' => '0',
                'is_taxable' => true,
            ],
            [
                'quantity' => '1',
                'unit_price' => '500000',
                'discount_type' => 'fixed',
                'discount_value' => '0',
                'is_taxable' => false,
            ],
        ],
        'fixed',
        '150000',
        '11.00',
    );

    expect($result['items'])->toHaveCount(2)
        ->and($result['items'][0]['discount_amount'])->toBe('0.0000')
        ->and($result['items'][0]['line_total'])->toBe('1000000.0000')
        ->and($result['items'][1]['discount_amount'])->toBe('0.0000')
        ->and($result['items'][1]['line_total'])->toBe('500000.0000')
        ->and($result['subtotal'])->toBe('1500000.0000')
        ->and($result['discount_amount'])->toBe('150000.0000')
        ->and($result['dpp_amount'])->toBe('900000.0000')
        ->and($result['tax_amount'])->toBe('99000.0000')
        ->and($result['grand_total'])->toBe('1449000.0000');
});

test('calculates percentage and fixed line discounts and a percentage global discount', function () {
    $result = (new QuotationCalculatorService)->calculate(
        [
            [
                'quantity' => '2',
                'unit_price' => '500000',
                'discount_type' => 'percentage',
                'discount_value' => '10',
                'is_taxable' => true,
            ],
            [
                'quantity' => '1',
                'unit_price' => '500000',
                'discount_type' => 'fixed',
                'discount_value' => '50000',
                'is_taxable' => false,
            ],
        ],
        'percentage',
        '10',
        '11.00',
    );

    expect($result['items'][0]['discount_amount'])->toBe('100000.0000')
        ->and($result['items'][0]['line_total'])->toBe('900000.0000')
        ->and($result['items'][1]['discount_amount'])->toBe('50000.0000')
        ->and($result['items'][1]['line_total'])->toBe('450000.0000')
        ->and($result['subtotal'])->toBe('1350000.0000')
        ->and($result['discount_amount'])->toBe('135000.0000')
        ->and($result['dpp_amount'])->toBe('810000.0000')
        ->and($result['tax_amount'])->toBe('89100.0000')
        ->and($result['grand_total'])->toBe('1304100.0000');
});

test('rounds stored money half-up to zero decimals', function (
    string $unitPrice,
    string $discountValue,
    bool $isTaxable,
    string $taxRate,
    string $expectedDiscountAmount,
    string $expectedLineTotal,
    string $expectedDpp,
    string $expectedTax,
    string $expectedGrandTotal,
) {
    $result = (new QuotationCalculatorService)->calculate(
        [
            [
                'quantity' => '1',
                'unit_price' => $unitPrice,
                'discount_type' => 'fixed',
                'discount_value' => $discountValue,
                'is_taxable' => $isTaxable,
            ],
        ],
        'fixed',
        '0',
        $taxRate,
    );

    expect($result['items'][0]['discount_amount'])->toBe($expectedDiscountAmount)
        ->and($result['items'][0]['line_total'])->toBe($expectedLineTotal)
        ->and($result['subtotal'])->toBe($expectedLineTotal)
        ->and($result['dpp_amount'])->toBe($expectedDpp)
        ->and($result['tax_amount'])->toBe($expectedTax)
        ->and($result['grand_total'])->toBe($expectedGrandTotal);
})->with([
    'round down below half' => ['1000.4999', '0', false, '11.00', '0.0000', '1000.0000', '0.0000', '0.0000', '1000.0000'],
    'round exact half up' => ['1000.5000', '0', false, '11.00', '0.0000', '1001.0000', '0.0000', '0.0000', '1001.0000'],
    'round discount half up and line half up' => ['1000', '50.5', false, '0.00', '51.0000', '950.0000', '0.0000', '0.0000', '950.0000'],
    'round tax and grand total half up' => ['50', '0', true, '11.00', '0.0000', '50.0000', '50.0000', '6.0000', '56.0000'],
]);

test('returns zeros without dividing by zero when subtotal is zero', function () {
    $result = (new QuotationCalculatorService)->calculate(
        [
            [
                'quantity' => '1',
                'unit_price' => '0',
                'discount_type' => 'percentage',
                'discount_value' => '10',
                'is_taxable' => true,
            ],
            [
                'quantity' => '2',
                'unit_price' => '0',
                'discount_type' => 'fixed',
                'discount_value' => '0',
                'is_taxable' => false,
            ],
        ],
        'percentage',
        '10',
        '11.00',
    );

    expect($result['items'])->toHaveCount(2)
        ->and($result['items'][0]['discount_amount'])->toBe('0.0000')
        ->and($result['items'][0]['line_total'])->toBe('0.0000')
        ->and($result['items'][1]['discount_amount'])->toBe('0.0000')
        ->and($result['items'][1]['line_total'])->toBe('0.0000')
        ->and($result['subtotal'])->toBe('0.0000')
        ->and($result['discount_amount'])->toBe('0.0000')
        ->and($result['dpp_amount'])->toBe('0.0000')
        ->and($result['tax_amount'])->toBe('0.0000')
        ->and($result['grand_total'])->toBe('0.0000');
});

test('handles many rows with proportional allocation', function () {
    $items = [];

    for ($i = 0; $i < 10; $i++) {
        $items[] = [
            'quantity' => '1',
            'unit_price' => '100000',
            'discount_type' => 'fixed',
            'discount_value' => '0',
            'is_taxable' => $i % 2 === 0,
        ];
    }

    $result = (new QuotationCalculatorService)->calculate($items, 'percentage', '15', '11.00');

    expect($result['items'])->toHaveCount(10)
        ->and($result['subtotal'])->toBe('1000000.0000')
        ->and($result['discount_amount'])->toBe('150000.0000')
        ->and($result['dpp_amount'])->toBe('425000.0000')
        ->and($result['tax_amount'])->toBe('46750.0000')
        ->and($result['grand_total'])->toBe('896750.0000');

    foreach ($result['items'] as $item) {
        expect($item['discount_amount'])->toBe('0.0000')
            ->and($item['line_total'])->toBe('100000.0000');
    }
});
