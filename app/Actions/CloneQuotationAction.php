<?php

namespace App\Actions;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use App\Services\QuotationCalculatorService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CloneQuotationAction
{
    public function __construct(
        private DocumentNumberGenerator $numbers,
        private QuotationCalculatorService $calculator,
    ) {}

    public function execute(
        Quotation $source,
        User $actor,
        ?int $customerId = null,
        ?string $quotationDate = null,
        ?string $ipAddress = null,
    ): Quotation {
        return DB::transaction(function () use (
            $source,
            $actor,
            $customerId,
            $quotationDate,
            $ipAddress,
        ) {
            $items = $source->items()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $calculated = $this->calculator->calculate(
                $this->calculationItems($items),
                $source->discount_type,
                $this->numericString($source->discount_value),
                $this->numericString($source->tax_rate),
            );

            $date = $quotationDate ?? now('Asia/Jakarta')->toDateString();
            [$year, $month] = array_map('intval', explode('-', $date));

            $clone = Quotation::create([
                'uuid' => (string) Str::uuid(),
                'customer_id' => $customerId ?? $source->customer_id,
                'created_by' => $actor->id,
                'approved_by' => null,
                'root_quotation_id' => null,
                'parent_quotation_id' => null,
                'quotation_number' => $this->numbers->next('QT', $year, $month),
                'revision_number' => 0,
                'is_latest' => true,
                'status' => QuotationStatus::Draft,
                'quotation_date' => $date,
                'valid_until' => $source->valid_until->toDateString(),
                'payment_terms' => $source->payment_terms,
                'terms_and_conditions' => $source->terms_and_conditions,
                'rejection_reason' => null,
                'subtotal' => $calculated['subtotal'],
                'discount_type' => $source->discount_type,
                'discount_value' => $source->discount_value,
                'discount_amount' => $calculated['discount_amount'],
                'dpp_amount' => $calculated['dpp_amount'],
                'tax_rate' => $source->tax_rate,
                'tax_amount' => $calculated['tax_amount'],
                'grand_total' => $calculated['grand_total'],
            ]);

            foreach ($items as $index => $item) {
                $clone->items()->create([
                    'product_id' => $item->product_id,
                    'sort_order' => $item->sort_order,
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'unit' => $item->unit,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_type' => $item->discount_type,
                    'discount_value' => $item->discount_value,
                    'discount_amount' => $calculated['items'][$index]['discount_amount'],
                    'is_taxable' => $item->is_taxable,
                    'line_total' => $calculated['items'][$index]['line_total'],
                ]);
            }

            $clone->logs()->create([
                'user_id' => $actor->id,
                'action' => 'cloned',
                'from_status' => null,
                'to_status' => QuotationStatus::Draft->value,
                'notes' => null,
                'ip_address' => $ipAddress,
            ]);

            return $clone;
        });
    }

    /**
     * @param  Collection<int, QuotationItem>  $items
     * @return array<int, array{quantity: numeric-string, unit_price: numeric-string, discount_type: string, discount_value: numeric-string, is_taxable: bool}>
     */
    private function calculationItems($items): array
    {
        $prepared = [];

        foreach ($items as $item) {
            $prepared[] = [
                'quantity' => $this->numericString($item->quantity),
                'unit_price' => $this->numericString($item->unit_price),
                'discount_type' => $item->discount_type,
                'discount_value' => $this->numericString($item->discount_value),
                'is_taxable' => $item->is_taxable,
            ];
        }

        return $prepared;
    }

    /**
     * @return numeric-string
     */
    private function numericString(string $value): string
    {
        if (! is_numeric($value)) {
            throw new \InvalidArgumentException('Nilai numerik tidak valid.');
        }

        return $value;
    }
}
