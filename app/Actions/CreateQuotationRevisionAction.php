<?php

namespace App\Actions;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use App\Services\QuotationCalculatorService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CreateQuotationRevisionAction
{
    public function __construct(
        private QuotationCalculatorService $calculator,
    ) {}

    public function execute(Quotation $quotation, User $actor, ?string $ipAddress = null): Quotation
    {
        return DB::transaction(function () use ($quotation, $actor, $ipAddress) {
            $parent = Quotation::query()
                ->whereKey($quotation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize('revise', $parent);

            $rootId = $parent->root_quotation_id ?? $parent->id;
            $root = $rootId === $parent->id
                ? $parent
                : Quotation::query()->findOrFail($rootId);

            $items = $parent->items()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $calculated = $this->calculator->calculate(
                $this->calculationItems($items),
                $parent->discount_type,
                $this->numericString($parent->discount_value),
                $this->numericString($parent->tax_rate),
            );

            $revisionNumber = $parent->revision_number + 1;

            $revision = Quotation::create([
                'uuid' => (string) Str::uuid(),
                'customer_id' => $parent->customer_id,
                'created_by' => $actor->id,
                'approved_by' => null,
                'root_quotation_id' => $rootId,
                'parent_quotation_id' => $parent->id,
                'quotation_number' => sprintf('%s-Rev%d', $root->quotation_number, $revisionNumber),
                'revision_number' => $revisionNumber,
                'is_latest' => true,
                'status' => QuotationStatus::Draft,
                'quotation_date' => $parent->quotation_date->toDateString(),
                'valid_until' => $parent->valid_until->toDateString(),
                'payment_terms' => $parent->payment_terms,
                'terms_and_conditions' => $parent->terms_and_conditions,
                'rejection_reason' => null,
                'subtotal' => $calculated['subtotal'],
                'discount_type' => $parent->discount_type,
                'discount_value' => $parent->discount_value,
                'discount_amount' => $calculated['discount_amount'],
                'dpp_amount' => $calculated['dpp_amount'],
                'tax_rate' => $parent->tax_rate,
                'tax_amount' => $calculated['tax_amount'],
                'grand_total' => $calculated['grand_total'],
            ]);

            foreach ($items as $index => $item) {
                $revision->items()->create([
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

            $parent->update(['is_latest' => false]);

            $revision->logs()->create([
                'user_id' => $actor->id,
                'action' => 'revised',
                'from_status' => $parent->status->value,
                'to_status' => QuotationStatus::Draft->value,
                'notes' => null,
                'ip_address' => $ipAddress,
            ]);

            return $revision;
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
