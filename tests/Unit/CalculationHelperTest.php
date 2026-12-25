<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\CalculationHelper;
use App\Helpers\CommonHelper;
use PHPUnit\Framework\TestCase;

class CalculationHelperTest extends TestCase
{
    public function test_order_item_metrics_and_bill_totals_calculations(): void
    {
        $metrics = CalculationHelper::computeOrderItemMetrics([
            'qty' => 2,
            'gross_wt' => 12.000,
            'less_wt' => 2.000,
            'purity_pct' => 91.67,
            'wastage_pct' => 2.00,
            'gold_rate' => 10000,
            'making_charges' => 500,
            'making_unit' => 'per_gram',
            'labour_amount' => 1000,
        ]);

        $this->assertSame(10.0, $metrics['net_wt']);
        $this->assertSame(0.2, $metrics['wastage_wt']);
        $this->assertSame(9.367, $metrics['fine_wt']);
        $this->assertSame(106000.0, $metrics['estimated_amount']);

        $bill = CalculationHelper::computeBillTotals(100000.0, 3.0, 5000.0);
        $this->assertSame(95000.0, $bill['subtotal'] - $bill['discount']);
        $this->assertSame(2850.0, $bill['gst_amount']);
        $this->assertSame(97850.0, $bill['total_amount']);

        $this->assertTrue(CommonHelper::isValidIndianPhone('+91 98765-43210'));
        $this->assertFalse(CommonHelper::isValidIndianPhone('5876543210'));
        $this->assertTrue(CommonHelper::isValidPurity(91.67));
        $this->assertFalse(CommonHelper::isValidPurity(101));
    }
}
