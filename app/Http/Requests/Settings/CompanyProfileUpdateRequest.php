<?php

namespace App\Http\Requests\Settings;

use App\Concerns\CompanyProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompanyProfileUpdateRequest extends FormRequest
{
    use CompanyProfileValidationRules;

    /** Get the validation rules that apply to the request. *
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return $this->companyProfileRules();
    }
}
