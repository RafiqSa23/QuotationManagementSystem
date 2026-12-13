<?php

namespace App\Concerns;

use App\Models\CompanyProfile;
use App\Validation\Rules\TaxRate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait CompanyProfileValidationRules
{
    /** Get the validation rules used to validate company profiles. *
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function companyProfileRules(): array
    {
        $profileId = CompanyProfile::query()->value('id');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:10', Rule::unique('company_profiles')->ignore($profileId)],
            'npwp' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('company_profiles')->ignore($profileId)],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'bank_account_info' => ['nullable', 'string'],
            'default_terms' => ['nullable', 'string'],
            'default_tax_rate' => ['required', 'numeric', 'between:0,100', new TaxRate],
        ];
    }
}
