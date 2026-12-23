<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class QuotationCalculatorService
{
    private const SCALE = 4;

    private const ZERO = '0.0000';

    /**
     * Calculate line, discount, tax, and grand totals using BCMath at scale 4.
     *
     * @param  array<int, array{
     *     quantity: numeric-string,
     *     unit_price: numeric-string,
     *     discount_type?: string,
     *     discount_value?: numeric-string,
     *     is_taxable?: bool
     * }>  $items
     * @param  numeric-string  $discountValue
     * @param  numeric-string  $taxRate
     * @return array{
     *     items: array<int, array{discount_amount: numeric-string, line_total: numeric-string}>,
     *     subtotal: numeric-string,
     *     discount_amount: numeric-string,
     *     dpp_amount: numeric-string,
     *     tax_amount: numeric-string,
     *     grand_total: numeric-string
     * }
     */
    public function calculate(
        array $items,
        string $discountType,
        string $discountValue,
        string $taxRate,
    ): array {
        $lines = [];
        $subtotal = self::ZERO;

        foreach ($items as $index => $item) {
            $lineDiscountType = $item['discount_type'] ?? 'fixed';
            $lineDiscountValue = $item['discount_value'] ?? '0';
            $grossLine = bcmul($item['unit_price'], $item['quantity'], self::SCALE);

            $this->assertDiscount(
                $lineDiscountType,
                $lineDiscountValue,
                $grossLine,
                "items.{$index}.",
            );

            $discountAmount = $this->discountAmount($grossLine, $lineDiscountType, $lineDiscountValue);
            $lineTotal = bcsub($grossLine, $discountAmount, self::SCALE);
            $subtotal = bcadd($subtotal, $lineTotal, self::SCALE);

            $lines[] = [
                'discount_amount' => $discountAmount,
                'line_total' => $lineTotal,
                'is_taxable' => (bool) ($item['is_taxable'] ?? false),
            ];
        }

        $this->assertDiscount($discountType, $discountValue, $subtotal, '');

        $globalDiscount = $this->discountAmount($subtotal, $discountType, $discountValue);
        $dpp = self::ZERO;
        $netTotal = self::ZERO;
        $calculatedItems = [];

        foreach ($lines as $line) {
            $share = bccomp($subtotal, '0', self::SCALE) === 0
                ? self::ZERO
                : bcdiv(
                    bcmul($globalDiscount, $line['line_total'], self::SCALE),
                    $subtotal,
                    self::SCALE,
                );
            $net = bcsub($line['line_total'], $share, self::SCALE);
            $netTotal = bcadd($netTotal, $net, self::SCALE);

            if ($line['is_taxable']) {
                $dpp = bcadd($dpp, $net, self::SCALE);
            }

            $calculatedItems[] = [
                'discount_amount' => $this->money($line['discount_amount']),
                'line_total' => $this->money($line['line_total']),
            ];
        }

        $taxAmount = bcdiv(bcmul($dpp, $taxRate, self::SCALE), '100', self::SCALE);
        $grandTotal = bcadd($netTotal, $taxAmount, self::SCALE);

        return [
            'items' => $calculatedItems,
            'subtotal' => $this->money($subtotal),
            'discount_amount' => $this->money($globalDiscount),
            'dpp_amount' => $this->money($dpp),
            'tax_amount' => $this->money($taxAmount),
            'grand_total' => $this->money($grandTotal),
        ];
    }

    /**
     * Validate discount type, non-negativity, percentage ceiling, and fixed bound.
     *
     * @param  numeric-string  $value
     * @param  numeric-string  $base
     */
    private function assertDiscount(string $type, string $value, string $base, string $prefix): void
    {
        if (! in_array($type, ['percentage', 'fixed'], true)) {
            throw ValidationException::withMessages([
                $prefix.'discount_type' => 'Tipe diskon harus percentage atau fixed.',
            ]);
        }

        if (bccomp($value, '0', self::SCALE) < 0) {
            throw ValidationException::withMessages([
                $prefix.'discount_value' => 'Nilai diskon tidak boleh negatif.',
            ]);
        }

        if ($type === 'percentage' && bccomp($value, '100', self::SCALE) > 0) {
            throw ValidationException::withMessages([
                $prefix.'discount_value' => 'Persentase diskon tidak boleh melebihi 100.',
            ]);
        }

        if ($type === 'fixed' && bccomp($value, $base, self::SCALE) > 0) {
            throw ValidationException::withMessages([
                $prefix.'discount_value' => $prefix === ''
                    ? 'Diskon tetap tidak boleh melebihi subtotal.'
                    : 'Diskon tetap tidak boleh melebihi nilai baris.',
            ]);
        }
    }

    /**
     * @param  numeric-string  $base
     * @param  numeric-string  $value
     * @return numeric-string
     */
    private function discountAmount(string $base, string $type, string $value): string
    {
        if ($type === 'percentage') {
            return bcdiv(bcmul($base, $value, self::SCALE), '100', self::SCALE);
        }

        return bcadd($value, '0', self::SCALE);
    }

    /**
     * Round a non-negative BCMath amount half-up to whole rupiah, stored at scale 4.
     *
     * @param  numeric-string  $value
     * @return numeric-string
     */
    private function money(string $value): string
    {
        $rounded = bcadd($value, '0.5', 0);

        return bcadd($rounded, '0', self::SCALE);
    }
}
