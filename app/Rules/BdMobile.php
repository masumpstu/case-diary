<?php

namespace App\Rules;

use App\Support\Bangla;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BdMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== null && $value !== '' && ! Bangla::msisdn((string) $value)) {
            $fail(__('Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'));
        }
    }
}
