<?php

use App\Helpers\CommonHelper;

if (! function_exists('format_inr')) {
    function format_inr(float|int|string|null $amount, int $decimals = 0): string
    {
        return CommonHelper::formatCurrency($amount, $decimals);
    }
}

if (! function_exists('format_weight')) {
    function format_weight(float|int|string|null $weight, int $decimals = 3): string
    {
        return CommonHelper::formatWeight($weight, $decimals);
    }
}

if (! function_exists('format_erp_date')) {
    function format_erp_date(mixed $date, string $format = 'd M Y'): string
    {
        return CommonHelper::formatDate($date, $format);
    }
}

if (! function_exists('normalize_indian_phone')) {
    function normalize_indian_phone(?string $phone): string
    {
        return CommonHelper::normalizeIndianPhone($phone);
    }
}
