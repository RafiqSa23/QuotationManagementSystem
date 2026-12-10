<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $npwp
 * @property string $address
 * @property string $phone
 * @property string $email
 * @property string|null $logo_path
 * @property string|null $bank_account_info
 * @property string|null $default_terms
 * @property string $default_tax_rate
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'id',
    'name',
    'code',
    'npwp',
    'address',
    'phone',
    'email',
    'logo_path',
    'bank_account_info',
    'default_terms',
    'default_tax_rate',
])]
class CompanyProfile extends Model
{
    protected function casts(): array
    {
        return [
            'default_tax_rate' => 'decimal:2',
        ];
    }
}
