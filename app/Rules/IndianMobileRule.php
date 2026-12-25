<?php

declare(strict_types=1);

namespace App\Rules;

use App\Helpers\CommonHelper;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IndianMobileRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! CommonHelper::isValidIndianPhone((string) $value)) {
            $fail('Please enter a valid 10-digit mobile number.');
        }
    }
}
