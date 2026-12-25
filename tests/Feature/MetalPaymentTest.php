<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CustomerLedgerEntry;
use App\Models\CustomerOrder;
use App\Models\OrderAdvance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetalPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_metal_entries_validation_rejects_tunch_over_100_and_net_over_gross(): void
    {
        $baseItem = [
            'metal' => 'Gold',
            'carat' => '22K',
            'purity_pct' => 91.67,
            'qty' => 1,
            'gross_wt' => 10.000,
            'making_unit' => 'per_gram',
        ];

        $this->postJson(route('orders.store'), [
            'customer_name' => 'Metal Client',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-23',
            'metal_entries' => [
                [
                    'metal' => 'Gold',
                    'metal_sub_type' => 'Kacha',
                    'gross_wt' => 10.000,
                    'net_wt' => 12.000,
                    'tunch' => 105,
                    'rate' => 15100,
                ],
            ],
            'items' => [$baseItem],
        ])->assertStatus(422)->assertJsonValidationErrors(['metal_entries.0.tunch', 'metal_entries.0.net_wt']);
    }

    public function test_multiple_gold_and_silver_entries_edit_remove_and_ledger_sync(): void
    {
        $baseItem = [
            'metal' => 'Gold',
            'carat' => '22K',
            'purity_pct' => 91.67,
            'gold_rate' => 15000,
            'qty' => 1,
            'gross_wt' => 20.000,
            'making_unit' => 'per_gram',
        ];

        // Create combined Cash + 2 Gold entries + 1 Silver entry
        $this->postJson(route('orders.store'), [
            'customer_name' => 'Suresh Patel',
            'customer_phone' => '9898989898',
            'order_date' => '2026-12-23',
            'cash_advance' => 10000,
            'metal_entries' => [
                [
                    'metal' => 'Gold',
                    'metal_sub_type' => 'Kacha',
                    'jewellery_type' => 'Old Chain',
                    'gross_wt' => 5.000,
                    'net_wt' => 5.000,
                    'tunch' => 90.00,
                    'rate' => 15000,
                ],
                [
                    'metal' => 'Gold',
                    'metal_sub_type' => 'Pakka',
                    'jewellery_type' => 'Gold Coin',
                    'gross_wt' => 2.000,
                    'net_wt' => 2.000,
                    'tunch' => 99.50,
                    'rate' => 15000,
                ],
                [
                    'metal' => 'Silver',
                    'metal_sub_type' => 'Kacha',
                    'jewellery_type' => 'Payal',
                    'gross_wt' => 50.000,
                    'net_wt' => 48.000,
                    'tunch' => 90.00,
                    'rate' => 100,
                ],
            ],
            'items' => [$baseItem],
        ])->assertStatus(201);

        $order = CustomerOrder::with(['advances', 'items'])->firstOrFail();
        $this->assertSame(4, $order->advances->count());
        $this->assertSame(4, CustomerLedgerEntry::where('customer_order_id', $order->id)->count());

        $balances = $order->customer->balances();
        $this->assertSame(10000.0, $balances['cash']);
        // Gold: 5*0.9 (4.500) + 2*0.995 (1.990) = 6.490
        $this->assertSame(6.49, $balances['gold']);
        // Silver: 48*0.9 = 43.200
        $this->assertSame(43.2, $balances['silver']);

        // Edit order: keep 1st Gold entry (updated), remove 2nd Gold entry & Silver entry
        $gold1 = $order->advances->where('payment_type', 'gold')->first();
        $item = $order->items->first();

        $this->putJson(route('orders.update', $order), [
            'customer_id' => $order->customer_id,
            'customer_name' => 'Suresh Patel',
            'customer_phone' => '9898989898',
            'order_date' => '2026-12-23',
            'metal_entries' => [
                [
                    'id' => $gold1->id,
                    'metal' => 'Gold',
                    'metal_sub_type' => 'Pakka',
                    'jewellery_type' => 'Updated Chain',
                    'gross_wt' => 4.000,
                    'net_wt' => 4.000,
                    'tunch' => 90.00,
                    'rate' => 15000,
                ],
            ],
            'items' => [
                array_merge($baseItem, ['id' => $item->id]),
            ],
        ])->assertStatus(200);

        $this->assertSame(1, OrderAdvance::where('customer_order_id', $order->id)->whereIn('payment_type', ['gold', 'silver'])->count());
        $updatedBal = $order->customer->balances();
        $this->assertSame(3.6, $updatedBal['gold']);
        $this->assertSame(0.0, $updatedBal['silver']);
    }
}
