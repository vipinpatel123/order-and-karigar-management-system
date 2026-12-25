<?php

namespace App\Helpers;

class CalculationHelper
{
    /**
     * Calculate item weights, making, labour, and estimated total.
     *
     * @return array<string, float|string>
     */
    public static function computeOrderItemMetrics(array $item): array
    {
        $qty = max(1, (int) ($item['qty'] ?? 1));
        $grossWt = max(0.0, round((float) ($item['gross_wt'] ?? 0), 3));
        $lessWt = max(0.0, round((float) ($item['less_wt'] ?? 0), 3));
        $netWt = max(0.0, round($grossWt - $lessWt, 3));
        $purityPct = min(100.0, max(0.0, round((float) ($item['purity_pct'] ?? 91.67), 3)));
        $wastagePct = min(100.0, max(0.0, round((float) ($item['wastage_pct'] ?? 0), 3)));
        $wastageWt = round($netWt * ($wastagePct / 100), 3);
        $fineWt = round(($netWt * ($purityPct / 100)) + $wastageWt, 3);
        $rate = max(0.0, round((float) ($item['gold_rate'] ?? 0), 2));
        $makingInput = max(0.0, round((float) ($item['making_charges'] ?? 0), 2));
        $makingUnit = $item['making_unit'] ?? 'per_gram';
        $labour = max(0.0, round((float) ($item['labour_amount'] ?? 0), 2));

        $makingTotal = match ($makingUnit) {
            'per_gram' => round($makingInput * $netWt, 2),
            'per_piece' => round($makingInput * $qty, 2),
            default => $makingInput,
        };

        $metalValue = $rate > 0 ? round($netWt * $rate, 2) : 0.0;
        $estimatedAmount = round($metalValue + $makingTotal + $labour, 2);

        return [
            'gross_wt' => $grossWt,
            'less_wt' => $lessWt,
            'net_wt' => $netWt,
            'expected_wt' => $netWt > 0 ? $netWt : $grossWt,
            'purity_pct' => $purityPct,
            'wastage_pct' => $wastagePct,
            'wastage_wt' => $wastageWt,
            'fine_wt' => $fineWt,
            'gold_rate' => $rate,
            'making_charges' => $makingInput,
            'making_unit' => $makingUnit,
            'labour_amount' => $labour,
            'estimated_amount' => $estimatedAmount,
        ];
    }

    /**
     * Calculate Karigar work receipt weights (Net, Wastage, Fine, CD).
     *
     * @return array<string, float>
     */
    public static function computeKarigarReceiptMetrics(
        float $grossWt,
        float $stoneWt,
        float $tunch,
        float $wastagePct,
        float $cdPurity
    ): array {
        $netWt = max(0.0, round($grossWt - $stoneWt, 3));
        $wastageWt = round($netWt * ($wastagePct / 100), 3);
        $fineWt = round($netWt * (($tunch + $wastagePct) / 100), 3);
        $cdWt = $cdPurity > 0 ? round($fineWt / ($cdPurity / 100), 3) : $netWt;

        return [
            'net_wt' => $netWt,
            'wastage_wt' => $wastageWt,
            'fine_wt' => $fineWt,
            'cd_wt' => $cdWt,
        ];
    }

    /**
     * Calculate Metal Advance fine weight and monetary value.
     *
     * @return array{gross_wt: float, net_wt: float, tunch: float, fine_wt: float, rate: float, amount: float}
     */
    public static function computeMetalAdvance(array $data): array
    {
        $grossWt = max(0.0, round((float) ($data['gross_wt'] ?? 0), 3));
        $netWt = max(0.0, round((float) ($data['net_wt'] ?? 0), 3));
        if ($netWt <= 0 && $grossWt > 0) {
            $netWt = $grossWt;
        }
        $tunch = min(100.0, max(0.0, round((float) ($data['tunch'] ?? 0), 3)));
        $fineWt = round($netWt * ($tunch / 100), 3);
        $rate = max(0.0, round((float) ($data['rate'] ?? 0), 2));
        $amount = round($fineWt * $rate, 2);

        return [
            'gross_wt' => $grossWt,
            'net_wt' => $netWt,
            'tunch' => $tunch,
            'fine_wt' => $fineWt,
            'rate' => $rate,
            'amount' => $amount,
        ];
    }

    public static function extractPurityPercent(string $purity): float
    {
        if (str_contains($purity, '24K')) {
            return 99.900;
        }
        if (str_contains($purity, '22K') || str_contains($purity, '916')) {
            return 91.670;
        }
        if (str_contains($purity, '20K')) {
            return 83.330;
        }
        if (str_contains($purity, '18K') || str_contains($purity, '750')) {
            return 75.000;
        }

        return 91.670;
    }

    /**
     * Calculate GST, discount, and net total for Purchase/Sell bills.
     *
     * @return array{subtotal: float, gst_amount: float, discount: float, total_amount: float}
     */
    public static function computeBillTotals(
        float $subtotal,
        float $gstPct = 3.0,
        float $discount = 0.0
    ): array {
        $sub = max(0.0, round($subtotal, 2));
        $disc = min($sub, max(0.0, round($discount, 2)));
        $taxable = max(0.0, round($sub - $disc, 2));
        $gst = round($taxable * (max(0.0, $gstPct) / 100), 2);
        $total = round($taxable + $gst, 2);

        return [
            'subtotal' => $sub,
            'gst_amount' => $gst,
            'discount' => $disc,
            'total_amount' => $total,
        ];
    }

    /**
     * Calculate 11-column Karigar item grid weights (never deducting stone weight twice).
     *
     * @return array<string, float|string>
     */
    public static function computeKarigarGridItemMetrics(array $item): array
    {
        $qty = max(1, (int) ($item['qty'] ?? 1));
        $grossWt = max(0.0, round((float) ($item['gross_wt'] ?? 0), 3));
        $lessWt = max(0.0, round((float) ($item['less_wt'] ?? 0), 3));
        $stoneWt = max(0.0, round((float) ($item['stone_wt'] ?? 0), 3));
        $netWt = max(0.0, round($grossWt - $lessWt - $stoneWt, 3));
        $purityPct = min(100.0, max(0.0, round((float) ($item['purity_pct'] ?? 91.67), 3)));
        $wastagePct = min(100.0, max(0.0, round((float) ($item['wastage_pct'] ?? 0), 3)));
        $wastageWt = round($netWt * ($wastagePct / 100), 3);
        $fineWt = round($netWt * (($purityPct + $wastagePct) / 100), 3);
        $cdPurity = min(100.0, max(0.01, round((float) ($item['cd_purity'] ?? 99.50), 3)));
        $cdWt = round(($fineWt * 100) / $cdPurity, 3);

        $rate = max(0.0, round((float) ($item['metal_rate'] ?? 0), 2));
        $makingInput = max(0.0, round((float) ($item['making_charges'] ?? 0), 2));
        $makingUnit = $item['making_unit'] ?? 'per_gram';
        $labour = max(0.0, round((float) ($item['labour_charges'] ?? $item['labour_amount'] ?? 0), 2));

        $makingTotal = match ($makingUnit) {
            'per_gram' => round($makingInput * $netWt, 2),
            'per_piece' => round($makingInput * $qty, 2),
            default => $makingInput,
        };

        $metalValue = $rate > 0 ? round($netWt * $rate, 2) : 0.0;
        $estimatedAmount = round($metalValue + $makingTotal + $labour, 2);

        return [
            'gross_wt' => $grossWt,
            'less_wt' => $lessWt,
            'stone_wt' => $stoneWt,
            'net_wt' => $netWt,
            'purity_pct' => $purityPct,
            'wastage_pct' => $wastagePct,
            'wastage_wt' => $wastageWt,
            'fine_wt' => $fineWt,
            'cd_purity' => $cdPurity,
            'cd_wt' => $cdWt,
            'gold_rate' => $rate,
            'making_charges' => $makingInput,
            'making_unit' => $makingUnit,
            'labour_amount' => $labour,
            'estimated_amount' => $estimatedAmount,
        ];
    }
}
