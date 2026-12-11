<?php

namespace App\Validation\Rules;

use Illuminate\Contracts\Validation\ValidationRule;

class TaxRate implements ValidationRule
{
    /** Run the validation rule. */
    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (! is_numeric($value) || $value < 0 || $value > 100) {
            $fail(__(' :attribute harus antara 0 hingga 100.', ['attribute' => $attribute]));
        }
    }
}
