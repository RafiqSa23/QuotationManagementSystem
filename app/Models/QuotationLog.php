<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $quotation_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $from_status
 * @property string|null $to_status
 * @property string|null $notes
 * @property string|null $ip_address
 * @property Carbon $created_at
 */
#[Fillable([
    'quotation_id',
    'user_id',
    'action',
    'from_status',
    'to_status',
    'notes',
    'ip_address',
])]
class QuotationLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
