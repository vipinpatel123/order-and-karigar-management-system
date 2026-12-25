<?php

declare(strict_types=1);

namespace App\Rules;

use App\Helpers\CommonHelper;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PercentageRule implements ValidationRule
{
    public function __construct(
        private readonly string $label = 'Percentage'
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! CommonHelper::isValidPurity($value)) {
            $fail("{$this->label} must be between 0% and 100%.");
        }
    }
}
