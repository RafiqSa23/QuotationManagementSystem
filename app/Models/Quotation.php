<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use Database\Factories\QuotationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $customer_id
 * @property int $created_by
 * @property int|null $approved_by
 * @property int|null $root_quotation_id
 * @property int|null $parent_quotation_id
 * @property string $quotation_number
 * @property int $revision_number
 * @property bool $is_latest
 * @property QuotationStatus $status
 * @property Carbon $quotation_date
 * @property Carbon $valid_until
 * @property string $payment_terms
 * @property string|null $terms_and_conditions
 * @property string|null $rejection_reason
 * @property string $subtotal
 * @property string $discount_type
 * @property string $discount_value
 * @property string $discount_amount
 * @property string $dpp_amount
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $grand_total
 * @property Carbon|null $submitted_at
 * @property Carbon|null $approved_at
 * @property Carbon|null $sent_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'uuid',
    'customer_id',
    'created_by',
    'approved_by',
    'root_quotation_id',
    'parent_quotation_id',
    'quotation_number',
    'revision_number',
    'is_latest',
    'status',
    'quotation_date',
    'valid_until',
    'payment_terms',
    'terms_and_conditions',
    'rejection_reason',
    'subtotal',
    'discount_type',
    'discount_value',
    'discount_amount',
    'dpp_amount',
    'tax_rate',
    'tax_amount',
    'grand_total',
    'submitted_at',
    'approved_at',
    'sent_at',
    'accepted_at',
])]
class Quotation extends Model
{
    /** @use HasFactory<QuotationFactory> */
    use HasFactory;

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'revision_number' => 'integer',
            'is_latest' => 'boolean',
            'quotation_date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'decimal:4',
            'discount_value' => 'decimal:4',
            'discount_amount' => 'decimal:4',
            'dpp_amount' => 'decimal:4',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:4',
            'grand_total' => 'decimal:4',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(self::class, 'root_quotation_id');
    }

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_quotation_id');
    }

    /**
     * @return HasMany<QuotationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    /**
     * @return HasMany<QuotationLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(QuotationLog::class);
    }
}
