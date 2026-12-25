<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrderCalculationDTO
{
    public function __construct(
        public float $grossWt,
        public float $lessWt,
        public float $netWt,
        public float $purityPct,
        public float $wastagePct,
        public float $wastageWt,
        public float $fineWt,
        public float $goldRate,
        public float $makingCharges,
        public string $makingUnit,
        public float $labourAmount,
        public float $estimatedAmount,
    ) {}

    public function toArray(): array
    {
        return [
            'gross_wt' => $this->grossWt,
            'less_wt' => $this->lessWt,
            'net_wt' => $this->netWt,
            'expected_wt' => $this->netWt > 0 ? $this->netWt : $this->grossWt,
            'purity_pct' => $this->purityPct,
            'wastage_pct' => $this->wastagePct,
            'wastage_wt' => $this->wastageWt,
            'fine_wt' => $this->fineWt,
            'gold_rate' => $this->goldRate,
            'making_charges' => $this->makingCharges,
            'making_unit' => $this->makingUnit,
            'labour_amount' => $this->labourAmount,
            'estimated_amount' => $this->estimatedAmount,
        ];
    }
}
