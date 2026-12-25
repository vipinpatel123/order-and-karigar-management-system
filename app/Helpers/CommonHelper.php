<?php

namespace App\Helpers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

class CommonHelper
{
    public const METAL_MASTERS = [
        'Gold' => [
            'carats' => [
                '24K' => ['purity' => 99.90, 'rate' => 16500.00],
                '22K' => ['purity' => 91.67, 'rate' => 15125.55],
                '20K' => ['purity' => 83.33, 'rate' => 13750.00],
                '18K' => ['purity' => 75.00, 'rate' => 12375.00],
            ],
        ],
        'Silver' => [
            'carats' => [
                '999' => ['purity' => 99.90, 'rate' => 110.00],
                '925' => ['purity' => 92.50, 'rate' => 102.00],
            ],
        ],
        'Other' => [
            'carats' => [
                'Platinum 950' => ['purity' => 95.00, 'rate' => 3500.00],
                'Standard' => ['purity' => 100.00, 'rate' => 0.00],
            ],
        ],
    ];

    public const JEWELLERY_TYPES = [
        'Ring',
        'Necklace',
        'Bangles',
        'Chain',
        'Earrings',
        'Pendant',
        'Mangalsutra',
        'Bracelet',
        'Payal',
    ];

    public const PRODUCT_NAMES = [
        'Gold Ring',
        'Diamond Ring',
        'Gold Necklace',
        'Gold Bangles',
        'Gold Chain',
        'Gold Pendant',
        'Mangalsutra',
        'Jhumka Earrings',
        'Silver Payal',
        'Custom Jewellery',
    ];

    public static function formatDate(mixed $date, string $format = 'd M Y'): string
    {
        if (empty($date)) {
            return '—';
        }

        return Carbon::parse($date)->format($format);
    }

    public static function formatCurrency(float|int|string|null $amount, int $decimals = 0): string
    {
        $val = (float) ($amount ?? 0);

        return '₹'.number_format($val, $decimals);
    }

    public static function formatWeight(float|int|string|null $weight, int $decimals = 3): string
    {
        return number_format((float) ($weight ?? 0), $decimals).' g';
    }

    public static function normalizeIndianPhone(?string $phone): string
    {
        $raw = trim((string) $phone);
        $raw = preg_replace('/[\s\-]+/', '', $raw) ?? '';
        if (str_starts_with($raw, '+91')) {
            $raw = substr($raw, 3);
        } elseif (strlen($raw) === 12 && str_starts_with($raw, '91')) {
            $raw = substr($raw, 2);
        }

        return $raw;
    }

    public static function isValidIndianPhone(?string $phone): bool
    {
        return (bool) preg_match('/^[6-9]\d{9}$/', self::normalizeIndianPhone($phone));
    }

    public static function isValidPurity(float|int|string|null $purity): bool
    {
        if (! is_numeric($purity)) {
            return false;
        }
        $val = (float) $purity;

        return $val >= 0 && $val <= 100;
    }

    public static function resolveExistingRoute(array $candidates): ?string
    {
        foreach ($candidates as $name) {
            if (Route::has($name)) {
                return $name;
            }
        }

        return null;
    }

    public static function amountInWords(float $amount): string
    {
        $rupees = (int) round(max(0.0, $amount));
        if ($rupees === 0) {
            return 'Rupees Zero only';
        }

        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $convertTwoDigits = static function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }

            return trim($tens[(int) ($n / 10)].' '.$ones[$n % 10]);
        };

        $parts = [];
        $crore = (int) ($rupees / 10000000);
        $rupees %= 10000000;
        if ($crore > 0) {
            $parts[] = self::convertUnderHundredThousand($crore, $ones, $tens).' Crore';
        }

        $lakh = (int) ($rupees / 100000);
        $rupees %= 100000;
        if ($lakh > 0) {
            $parts[] = $convertTwoDigits($lakh).' Lakh';
        }

        $thousand = (int) ($rupees / 1000);
        $rupees %= 1000;
        if ($thousand > 0) {
            $parts[] = $convertTwoDigits($thousand).' Thousand';
        }

        $hundred = (int) ($rupees / 100);
        $rupees %= 100;
        if ($hundred > 0) {
            $parts[] = $ones[$hundred].' Hundred';
        }

        if ($rupees > 0) {
            $parts[] = $convertTwoDigits($rupees);
        }

        return 'Rupees '.trim(implode(' ', $parts)).' only';
    }

    private static function convertUnderHundredThousand(int $num, array $ones, array $tens): string
    {
        if ($num < 20) {
            return $ones[$num];
        }
        if ($num < 100) {
            return trim($tens[(int) ($num / 10)].' '.$ones[$num % 10]);
        }

        return trim($ones[(int) ($num / 100)].' Hundred '.self::convertUnderHundredThousand($num % 100, $ones, $tens));
    }
}
