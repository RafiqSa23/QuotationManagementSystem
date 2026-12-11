<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property string|null $description
 * @property string $type
 * @property string $unit
 * @property string $base_price
 * @property string $cost_price
 * @property bool $is_taxable
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'sku',
    'name',
    'description',
    'type',
    'unit',
    'base_price',
    'cost_price',
    'is_taxable',
    'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:4',
            'cost_price' => 'decimal:4',
            'is_taxable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<QuotationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    /**
     * Only sales manager, admin, director, and finance may read cost_price.
     */
    public function canViewCostPrice(User $user): bool
    {
        return $user->hasAnyRole(['sales_manager', 'admin', 'director', 'finance']);
    }
}
