<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use App\Models\InventoryItem;
use App\Models\KarigarJob;
use App\Models\PurchaseBill;
use App\Models\SellBill;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingAndStockIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_order_to_karigar_to_purchase_to_stock_to_sell_to_delivery_workflow(): void
    {
        // 1. Create Order (2 pcs)
        $this->post(route('orders.store'), [
            'customer_name' => 'Priya Singh',
            'customer_phone' => '9090909090',
            'order_date' => '2026-12-22',
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'gold_rate' => 15000,
                    'item_name' => 'Gold Ring',
                    'qty' => 2,
                    'gross_wt' => 10.000,
                    'less_wt' => 0.000,
                    'making_unit' => 'per_gram',
                ],
            ],
        ])->assertRedirect(route('orders.index'));

        $order = CustomerOrder::firstOrFail();
        $item = CustomerOrderItem::firstOrFail();

        // 2. Assign Karigar
        $this->post(route('orders.assign-karigar', $item), [
            'new_karigar_name' => 'Mahesh Karigar',
            'assign_qty' => 2,
            'issued_gold_wt' => 10.500,
            'issue_date' => '2026-12-22',
        ])->assertRedirect(route('orders.index', ['tab' => 'karigar_work']));

        $job = KarigarJob::firstOrFail();

        // 3. Receive Karigar Work (2 pcs)
        $this->post(route('orders.receive-work', $item), [
            'karigar_job_id' => $job->id,
            'received_qty' => 2,
            'gross_wt' => 10.000,
            'stone_wt' => 0.000,
            'tunch' => 91.67,
            'wastage_pct' => 1.00,
            'cd_purity' => 91.67,
            'labour_amount' => 2000,
            'receipt_date' => '2026-12-22',
        ])->assertRedirect(route('orders.index', ['tab' => 'purchase_pending']));

        $item->refresh();
        $this->assertSame('purchase_pending', $item->status);

        // 4. Redirect to existing Purchase Billing page (does NOT change status yet)
        $purRedirect = $this->get(route('orders.purchase', $item));
        $purRedirect->assertRedirect();
        $this->assertStringContainsString('/purchases/create', $purRedirect->headers->get('Location'));
        $item->refresh();
        $this->assertSame('purchase_pending', $item->status);

        // 5. Partial Purchase (1 of 2 pcs)
        $this->post(route('purchases.store'), [
            'customer_order_item_id' => $item->id,
            'karigar_id' => $item->karigar_id,
            'karigar_job_no' => $item->karigar_job_no,
            'supplier_name' => 'Mahesh Karigar',
            'bill_date' => '2026-12-22',
            'item_name' => 'Gold Ring',
            'purity' => '22K',
            'qty' => 1,
            'net_wt' => 5.000,
            'rate' => 15000,
            'making_charges' => 1000,
            'gst_pct' => 3,
        ])->assertRedirect(route('orders.index'));

        $item->refresh();
        $this->assertSame(1, $item->purchased_qty);
        $this->assertSame('ready_for_sale', $item->status);
        $inv = InventoryItem::where('customer_order_item_id', $item->id)->firstOrFail();
        $this->assertSame(1, $inv->qty);

        // Over-purchase (> remaining 1 pc) must fail
        $this->post(route('purchases.store'), [
            'customer_order_item_id' => $item->id,
            'supplier_name' => 'Mahesh Karigar',
            'bill_date' => '2026-12-22',
            'item_name' => 'Gold Ring',
            'qty' => 2,
            'net_wt' => 10.000,
            'rate' => 15000,
        ])->assertSessionHasErrors('qty');

        // 6. Redirect to existing Sell Billing page
        $sellRedirect = $this->get(route('orders.sell', $item));
        $sellRedirect->assertRedirect();
        $this->assertStringContainsString('/sales/create', $sellRedirect->headers->get('Location'));

        // 7. Partial Sell (1 pc) -> deducts stock, keeps delivery separate
        $this->post(route('sales.store'), [
            'customer_order_item_id' => $item->id,
            'customer_id' => $order->customer_id,
            'bill_date' => '2026-12-22',
            'item_name' => 'Gold Ring',
            'purity' => '22K',
            'qty' => 1,
            'net_wt' => 5.000,
            'rate' => 15500,
            'making_charges' => 1500,
            'gst_pct' => 3,
            'paid_amount' => 50000,
        ])->assertRedirect(route('orders.index'));

        $item->refresh();
        $inv->refresh();
        $this->assertSame(1, $item->sold_qty);
        $this->assertSame(0, $inv->qty);
        $this->assertSame('sold', $inv->status);
        $this->assertSame(1, PurchaseBill::count());
        $this->assertSame(1, SellBill::count());
        $this->assertSame(2, StockMovement::count());

        // Over-sell (> available 0 pcs) must fail
        $this->post(route('sales.store'), [
            'customer_order_item_id' => $item->id,
            'customer_id' => $order->customer_id,
            'bill_date' => '2026-12-22',
            'item_name' => 'Gold Ring',
            'qty' => 1,
            'net_wt' => 5.000,
            'rate' => 15500,
        ])->assertSessionHasErrors('qty');
    }
}
