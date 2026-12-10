<?php

namespace App\Models;

use Database\Factories\QuotationItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $quotation_id
 * @property int|null $product_id
 * @property int $sort_order
 * @property string $item_name
 * @property string|null $description
 * @property string $unit
 * @property string $quantity
 * @property string $unit_price
 * @property string $discount_type
 * @property string $discount_value
 * @property string $discount_amount
 * @property bool $is_taxable
 * @property string $line_total
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'quotation_id',
    'product_id',
    'sort_order',
    'item_name',
    'description',
    'unit',
    'quantity',
    'unit_price',
    'discount_type',
    'discount_value',
    'discount_amount',
    'is_taxable',
    'line_total',
])]
class QuotationItem extends Model
{
    /** @use HasFactory<QuotationItemFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:4',
            'discount_value' => 'decimal:4',
            'discount_amount' => 'decimal:4',
            'is_taxable' => 'boolean',
            'line_total' => 'decimal:4',
        ];
    }

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
