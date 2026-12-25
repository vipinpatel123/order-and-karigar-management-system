<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use App\Models\Karigar;
use App\Models\KarigarJob;
use App\Models\OrderAdvance;
use App\Models\OrderItemAttachment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_management_page_renders_just_udhari_create_form_and_ju_logo(): void
    {
        $response = $this->get(route('orders.index'));
        $response->assertStatus(200);
        $response->assertSee('JUST UDHARI');
        $response->assertSee('Delivered Orders');
        $response->assertSee('Create new order');
        $response->assertSee('Order details');
        $response->assertSee('Item weight');
        $response->assertSee('Payment summary');
        $response->assertSee('Customer balance');
    }

    public function test_indian_mobile_dates_and_metal_carat_validations(): void
    {
        $baseItem = [
            'metal' => 'Gold',
            'carat' => '22K',
            'purity_pct' => 91.67,
            'qty' => 1,
            'gross_wt' => 5.000,
            'making_unit' => 'per_gram',
        ];

        foreach (['5876543210', '98765', '98765abc10', '98765432101'] as $badPhone) {
            $this->post(route('orders.store'), [
                'customer_name' => 'Test User',
                'customer_phone' => $badPhone,
                'order_date' => '2026-12-21',
                'items' => [$baseItem],
            ])->assertSessionHasErrors('customer_phone');
        }

        // Purity > 100% rejected
        $this->post(route('orders.store'), [
            'customer_name' => 'Test User',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'items' => [array_merge($baseItem, ['purity_pct' => 101])],
        ])->assertSessionHasErrors('items.0.purity_pct');

        // Zero quantity rejected
        $this->post(route('orders.store'), [
            'customer_name' => 'Test User',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'items' => [array_merge($baseItem, ['qty' => 0])],
        ])->assertSessionHasErrors('items.0.qty');

        // Negative weight & negative cash advance rejected
        $this->post(route('orders.store'), [
            'customer_name' => 'Test User',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'cash_advance' => -500,
            'items' => [array_merge($baseItem, ['gross_wt' => -2])],
        ])->assertSessionHasErrors(['cash_advance', 'items.0.gross_wt']);

        // Delivery date before order date
        $this->post(route('orders.store'), [
            'customer_name' => 'Test User',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'due_date' => '2026-12-20',
            'items' => [$baseItem],
        ])->assertSessionHasErrors('due_date');

        // Invalid carat for Silver
        $this->post(route('orders.store'), [
            'customer_name' => 'Test User',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '999',
                    'purity_pct' => 91.67,
                    'qty' => 1,
                    'gross_wt' => 5.000,
                    'making_unit' => 'per_gram',
                ],
            ],
        ])->assertSessionHasErrors('items.0.carat');

        // Valid 10-digit phone + duplicate submission token protection
        $this->post(route('orders.store'), [
            'submission_token' => 'dup_tok_123',
            'customer_name' => 'Test User',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'items' => [$baseItem],
        ])->assertRedirect(route('orders.index'));

        // Double-click with same submission_token must not create a 2nd order
        $this->post(route('orders.store'), [
            'submission_token' => 'dup_tok_123',
            'customer_name' => 'Test User',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'items' => [$baseItem],
        ])->assertSessionHas('warning');

        $this->assertSame(1, CustomerOrder::count());
        $this->assertSame('9876543210', Customer::firstOrFail()->phone);
        $this->get(route('orders.index', ['per_page' => 5]))
            ->assertStatus(200)
            ->assertSee('Type here to search')
            ->assertSee('erp-three-dot-btn')
            ->assertSee('ALL ORDERS DETAILS');
    }

    public function test_order_summary_and_deleted_orders_soft_delete_and_restore(): void
    {
        $this->post(route('orders.store'), [
            'customer_name' => 'Summary Client',
            'customer_phone' => '9876501234',
            'order_date' => now()->toDateString(),
            'cash_advance' => 5000,
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'gold_rate' => 10000,
                    'item_name' => 'Gold Chain',
                    'qty' => 1,
                    'gross_wt' => 10.000,
                    'making_unit' => 'per_gram',
                ],
            ],
        ])->assertRedirect(route('orders.index'));

        $order = CustomerOrder::firstOrFail();

        // 1. Order Summary Data
        $sumRes = $this->getJson(route('orders.summary-data', ['metal' => 'Gold']));
        $sumRes->assertStatus(200)
            ->assertJsonPath('cards.total_orders', 1)
            ->assertJsonPath('cards.received_amount', 5000)
            ->assertJsonCount(5, 'stage_wise')
            ->assertJsonCount(2, 'metal_wise');

        // 2. Soft-delete order (financial advance & ledger preserved)
        $this->delete(route('orders.destroy', $order))->assertRedirect(route('orders.index'));
        $this->assertSoftDeleted('customer_orders', ['id' => $order->id]);
        $this->assertSame(1, OrderAdvance::where('customer_order_id', $order->id)->count());
        $this->assertSame(1, CustomerLedgerEntry::where('customer_order_id', $order->id)->count());

        // 3. Deleted Orders Data
        $delRes = $this->getJson(route('orders.deleted-data'));
        $delRes->assertStatus(200)
            ->assertJsonPath('cards.deleted_orders', 1)
            ->assertJsonPath('cards.advance_received', 5000)
            ->assertJsonPath('rows.0.order_no', $order->order_no);

        // 4. Restore Order cleanly without duplicating advances/ledger
        $this->postJson(route('orders.restore', $order->id))
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertNotSoftDeleted('customer_orders', ['id' => $order->id]);
        $this->assertSame(1, OrderAdvance::where('customer_order_id', $order->id)->count());
        $this->assertSame(1, CustomerLedgerEntry::where('customer_order_id', $order->id)->count());
    }

    public function test_ajax_json_create_validation_and_helper_functions(): void
    {
        $this->assertSame('₹12,500', format_inr(12500));
        $this->assertSame('10.500 g', format_weight(10.5));
        $this->assertSame('9876543210', normalize_indian_phone('+91 98765-43210'));

        // AJAX 422 validation error response
        $this->postJson(route('orders.store'), [
            'customer_name' => 'Ajax User',
            'customer_phone' => '12345',
            'order_date' => '2026-12-22',
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(422)->assertJsonStructure(['message', 'errors']);

        // AJAX 201 standardized success response
        $this->postJson(route('orders.store'), [
            'customer_name' => 'Ajax User',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-22',
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(201)->assertJsonPath('success', true)->assertJsonStructure(['success', 'message', 'data' => ['order']]);
    }

    public function test_create_multi_item_order_with_weights_advances_edit_karigar_and_delivery(): void
    {
        // 1. Validate Less Weight > Gross Weight fails
        $this->post(route('orders.store'), [
            'customer_name' => 'Rahul Sharma',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'gold_rate' => 15125.55,
                    'item_name' => 'Gold Ring',
                    'qty' => 1,
                    'gross_wt' => 5.000,
                    'less_wt' => 6.000,
                    'making_unit' => 'per_gram',
                ],
            ],
        ])->assertSessionHasErrors('items.0.less_wt');

        // 2. Create multi-item order with Cash, Online, and Gold Advance
        $this->post(route('orders.store'), [
            'customer_name' => 'Rahul Sharma',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'due_date' => '2026-12-28',
            'notes' => '22K hallmark',
            'other_charges' => 500,
            'cash_advance' => 10000,
            'online_advances' => [
                ['amount' => 15000, 'payment_mode' => 'UPI'],
            ],
            'metal_advance_wt' => 2.500,
            'metal_advance_type' => 'Gold',
            'action_type' => 'submit',
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'gold_rate' => 10000,
                    'jewellery_type' => 'Ring',
                    'item_name' => 'Gold Ring',
                    'size' => '14',
                    'qty' => 2,
                    'gross_wt' => 12.000,
                    'less_wt' => 2.000,
                    'wastage_pct' => 2.00,
                    'making_charges' => 500,
                    'making_unit' => 'per_gram',
                    'labour_amount' => 1000,
                ],
                [
                    'metal' => 'Silver',
                    'carat' => '999',
                    'purity_pct' => 99.90,
                    'gold_rate' => 100,
                    'jewellery_type' => 'Payal',
                    'item_name' => 'Silver Payal',
                    'qty' => 1,
                    'gross_wt' => 20.000,
                    'less_wt' => 0.000,
                    'wastage_pct' => 0,
                    'making_charges' => 500,
                    'making_unit' => 'fixed',
                    'labour_amount' => 0,
                ],
            ],
        ])->assertRedirect(route('orders.index'));

        $order = CustomerOrder::with('items')->firstOrFail();
        $customer = Customer::firstOrFail();
        $this->assertCount(2, $order->items);

        // Urgent + Create & Print test
        $printRes = $this->post(route('orders.store'), [
            'customer_name' => 'Urgent Client',
            'customer_phone' => '9111122222',
            'order_date' => '2026-12-21',
            'is_urgent' => '1',
            'action_type' => 'create_and_print',
            'metal_advances' => [
                'gold' => [
                    'metal_sub_type' => 'Kacha',
                    'jewellery_type' => 'Old Chain',
                    'gross_wt' => 10.000,
                    'net_wt' => 10.000,
                    'tunch' => 90.00,
                    'rate' => 16000,
                ],
                'silver' => [
                    'metal_sub_type' => 'Pakka',
                    'jewellery_type' => 'Silver Coin',
                    'gross_wt' => 50.000,
                    'net_wt' => 50.000,
                    'tunch' => 99.00,
                    'rate' => 100,
                ],
            ],
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'qty' => 1,
                    'gross_wt' => 5.000,
                    'making_unit' => 'per_gram',
                ],
            ],
        ]);
        $printRes->assertSessionHasNoErrors();
        $urgentOrder = CustomerOrder::latest('id')->firstOrFail();
        $this->assertTrue($urgentOrder->is_urgent);
        // Gold: 10 * 90% = 9.000g * 16000 = 144000; Silver: 50 * 99% = 49.500g * 100 = 4950 => Paid = 148950
        $this->assertSame('148950.00', $urgentOrder->paid_amount);
        $printRes->assertRedirect(route('orders.print', $urgentOrder));
        $pdfResp = $this->get(route('orders.print', $urgentOrder))->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $pdfResp->getContent());

        // Edit urgent order metal advances without duplicating
        $urgentItem = $urgentOrder->items()->firstOrFail();
        $this->put(route('orders.update', $urgentOrder), [
            'customer_id' => $urgentOrder->customer_id,
            'customer_name' => 'Urgent Client',
            'customer_phone' => '9111122222',
            'order_date' => '2026-12-21',
            'metal_advances' => [
                'gold' => [
                    'metal_sub_type' => 'Kacha',
                    'jewellery_type' => 'Old Chain',
                    'gross_wt' => 10.000,
                    'net_wt' => 10.000,
                    'tunch' => 90.00,
                    'rate' => 16000,
                ],
            ],
            'items' => [
                [
                    'id' => $urgentItem->id,
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'qty' => 1,
                    'gross_wt' => 5.000,
                    'making_unit' => 'per_gram',
                ],
            ],
        ])->assertRedirect(route('orders.index'));
        $this->assertSame(1, $urgentOrder->advances()->where('payment_type', 'gold')->count());
        $this->assertSame(1, $urgentOrder->advances()->where('payment_type', 'silver')->count());

        // Item 1: Net=10g, Rate=10000 => 100000 + Making(500*10=5000) + Labour(1000) = 106000
        // Item 2: Net=20g, Rate=100 => 2000 + Making(500) = 2500
        // Others: 500 => Total = 109000, Paid = 25000, Balance Due = 84000
        $this->assertSame('109000.00', $order->total_amount);
        $this->assertSame('25000.00', $order->paid_amount);
        $this->assertSame('84000.00', $order->balance_due);

        $balances = $customer->balances();
        $this->assertSame(25000.0, $balances['cash']);
        $this->assertSame(2.5, $balances['gold']);
        $this->assertSame(0.0, $balances['silver']);

        // 3. Edit order without adding new advances -> must NOT duplicate old advances or ledger entries
        $item1 = $order->items[0];
        $item2 = $order->items[1];
        $this->put(route('orders.update', $order), [
            'customer_id' => $customer->id,
            'customer_name' => 'Rahul Sharma',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-21',
            'due_date' => '2026-12-29',
            'other_charges' => 1000,
            'items' => [
                [
                    'id' => $item1->id,
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'gold_rate' => 10000,
                    'item_name' => 'Gold Ring',
                    'qty' => 2,
                    'gross_wt' => 12.000,
                    'less_wt' => 2.000,
                    'wastage_pct' => 2.00,
                    'making_charges' => 500,
                    'making_unit' => 'per_gram',
                    'labour_amount' => 1000,
                ],
                [
                    'id' => $item2->id,
                    'metal' => 'Silver',
                    'carat' => '999',
                    'purity_pct' => 99.90,
                    'gold_rate' => 100,
                    'item_name' => 'Silver Payal',
                    'qty' => 1,
                    'gross_wt' => 20.000,
                    'less_wt' => 0.000,
                    'wastage_pct' => 0,
                    'making_charges' => 500,
                    'making_unit' => 'fixed',
                    'labour_amount' => 0,
                ],
            ],
        ])->assertRedirect(route('orders.index'));

        $this->assertSame(3, $order->advances()->count());
        $this->assertSame(3, $order->ledgerEntries()->count());
        $order->refresh();
        $this->assertSame('109500.00', $order->total_amount);
        $this->assertSame('25000.00', $order->paid_amount);

        // 4. Assign Karigar & Receive Work & Confirm Delivery
        $this->post(route('orders.assign-karigar', $item1), [
            'new_karigar_name' => 'Ramesh Soni',
            'assign_qty' => 2,
            'issued_gold_wt' => 11.000,
            'issue_date' => '2026-12-21',
        ])->assertRedirect(route('orders.index', ['tab' => 'karigar_work']));

        $job = KarigarJob::firstOrFail();
        $this->post(route('orders.receive-work', $item1), [
            'karigar_job_id' => $job->id,
            'received_qty' => 2,
            'gross_wt' => 10.500,
            'stone_wt' => 0.500,
            'tunch' => 91.67,
            'wastage_pct' => 2.00,
            'cd_purity' => 91.67,
            'labour_amount' => 2000,
            'receipt_date' => '2026-12-22',
        ])->assertRedirect(route('orders.index', ['tab' => 'purchase_pending']));

        $item1->refresh();
        $this->assertSame('purchase_pending', $item1->status);
    }

    public function test_transaction_rollback_and_uploaded_file_cleanup_on_failure(): void
    {
        Storage::fake('public');

        $this->mock(PaymentService::class, function ($mock) {
            $mock->shouldReceive('recordOrderAdvances')->once()->andThrow(new \RuntimeException('Simulated payment failure'));
        });

        $img = UploadedFile::fake()->image('design.jpg', 100, 100);

        $this->postJson(route('orders.store'), [
            'customer_name' => 'Rollback Client',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-22',
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'qty' => 1,
                    'gross_wt' => 5,
                    'making_unit' => 'per_gram',
                    'images' => [$img],
                ],
            ],
        ])->assertStatus(500)->assertJsonPath('success', false);

        $this->assertSame(0, CustomerOrder::count());
        $this->assertSame(0, CustomerOrderItem::count());
        $this->assertSame(0, OrderItemAttachment::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_optional_and_foreign_ids_and_partially_filled_online_advances_validation(): void
    {
        // 1. Create order with empty string IDs & untouched empty online_advances row -> 201 Created
        $createRes = $this->postJson(route('orders.store'), [
            'customer_name' => 'ID Test Client',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-23',
            'cash_advance' => 2000,
            'online_advances' => [
                ['id' => '', 'amount' => '0.00', 'payment_mode' => 'HDFC Bank', 'reference_no' => ''],
            ],
            'items' => [
                [
                    'id' => '',
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'gold_rate' => 15000,
                    'item_name' => 'Gold Chain',
                    'qty' => 1,
                    'gross_wt' => 10,
                    'making_unit' => 'per_gram',
                ],
            ],
        ])->assertStatus(201)->assertJsonPath('success', true);

        $orderId = $createRes->json('data.order.id');
        $itemId = $createRes->json('data.order.items.0.id');
        $this->assertIsInt($orderId);
        $this->assertIsInt($itemId);

        // 2. Partially filled online advance row (reference_no without positive amount) -> 422
        $this->postJson(route('orders.store'), [
            'customer_name' => 'Partial Online Client',
            'customer_phone' => '9876543211',
            'order_date' => '2026-12-23',
            'online_advances' => [
                ['amount' => '0.00', 'payment_mode' => 'HDFC Bank', 'reference_no' => 'UTR998877'],
            ],
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['online_advances.0.amount']);

        // 3. Create a second order to test cross-order ID ownership check on Edit
        $otherRes = $this->postJson(route('orders.store'), [
            'customer_name' => 'Other Client',
            'customer_phone' => '9876543212',
            'order_date' => '2026-12-23',
            'online_advances' => [
                ['amount' => 1500, 'payment_mode' => 'UPI', 'reference_no' => 'UPI111'],
            ],
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'qty' => 1, 'gross_wt' => 4, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(201);

        $otherItemId = $otherRes->json('data.order.items.0.id');
        $otherAdvId = $otherRes->json('data.order.advances.0.id');

        // 4. Attempting to edit Order 1 with Order 2's item ID or advance ID -> 422
        $this->putJson(route('orders.update', $orderId), [
            'customer_name' => 'ID Test Client',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-23',
            'online_advances' => [
                ['id' => $otherAdvId, 'amount' => 1500, 'payment_mode' => 'UPI'],
            ],
            'items' => [
                ['id' => $otherItemId, 'metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'qty' => 1, 'gross_wt' => 10, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.id', 'online_advances.0.id']);

        // 5. Valid Edit with existing item ID + new item (no id) + Cash + Online + Metal Advance -> 200
        $this->putJson(route('orders.update', $orderId), [
            'customer_name' => 'ID Test Client',
            'customer_phone' => '9876543210',
            'order_date' => '2026-12-23',
            'cash_advance' => 2500,
            'online_advances' => [
                ['amount' => 3000, 'payment_mode' => 'UPI', 'reference_no' => 'UPI222'],
            ],
            'metal_entries' => [
                ['metal' => 'Gold', 'metal_sub_type' => 'Kacha', 'jewellery_type' => 'Bangle', 'gross_wt' => 5, 'net_wt' => 5, 'tunch' => 90, 'rate' => 15000],
            ],
            'items' => [
                ['id' => $itemId, 'metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'gold_rate' => 15000, 'item_name' => 'Gold Chain', 'qty' => 1, 'gross_wt' => 10, 'making_unit' => 'per_gram'],
                ['metal' => 'Silver', 'carat' => '999', 'purity_pct' => 99.9, 'gold_rate' => 100, 'item_name' => 'Silver Ring', 'qty' => 2, 'gross_wt' => 8, 'making_unit' => 'fixed', 'making_charges' => 200],
            ],
        ])->assertStatus(200)->assertJsonPath('success', true);

        $updatedOrder = CustomerOrder::with(['items', 'advances'])->findOrFail($orderId);
        $this->assertCount(2, $updatedOrder->items);
        $this->assertCount(3, $updatedOrder->advances); // cash + online + gold
    }

    public function test_customer_search_silver_without_carat_purity_100_and_bank_required_validation(): void
    {
        $customer = Customer::create(['name' => 'Nihal Verma', 'phone' => '9876543219']);

        // 1. Customer AJAX search
        $this->getJson(route('orders.customers.search', ['q' => 'Nihal']))
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customers.0.id', $customer->id)
            ->assertJsonPath('data.customers.0.phone', '9876543219');

        // 2. Purity 101% fails; Online Advance > 0 without Bank fails
        $this->postJson(route('orders.store'), [
            'customer_name' => 'Nihal Verma',
            'customer_phone' => '9876543219',
            'order_date' => '2026-12-23',
            'online_advances' => [
                ['amount' => 1000, 'payment_mode' => ''],
            ],
            'items' => [
                ['metal' => 'Gold', 'carat' => '24K', 'purity_pct' => 101, 'qty' => 1, 'gross_wt' => 10, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.purity_pct', 'online_advances.0.payment_mode']);

        // 3. Silver item without carat + 100% purity -> 201 Created
        $this->postJson(route('orders.store'), [
            'customer_id' => $customer->id,
            'customer_name' => 'Nihal Verma',
            'customer_phone' => '9876543219',
            'order_date' => '2026-12-23',
            'items' => [
                ['metal' => 'Silver', 'purity_pct' => 100, 'gold_rate' => 110, 'item_name' => 'Silver Payal', 'qty' => 1, 'gross_wt' => 10, 'wastage_pct' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(201)->assertJsonPath('success', true);
    }

    public function test_karigar_search_labour_assignment_dompdf_receipt_and_xlsx_exports(): void
    {
        $karigar = Karigar::create(['name' => 'Vineet Soni', 'phone' => '9812345678', 'is_active' => true]);

        // 1. Karigar AJAX search
        $this->getJson(route('orders.karigars.search', ['q' => 'Vineet']))
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.karigars.0.id', $karigar->id)
            ->assertJsonPath('data.karigars.0.phone', '9812345678');

        // 2. Create order & assign karigar with labour_rate + labour_type
        $createRes = $this->postJson(route('orders.store'), [
            'customer_name' => 'Arjun Singh',
            'customer_phone' => '9907012388',
            'order_date' => '2026-12-23',
            'due_date' => '2026-12-30',
            'is_urgent' => '1',
            'cash_advance' => 20000,
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'gold_rate' => 15125.55, 'item_name' => 'Rope Chain', 'qty' => 1, 'gross_wt' => 14.5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(201);

        $orderId = $createRes->json('data.order.id');
        $itemId = $createRes->json('data.order.items.0.id');

        $this->post(route('orders.assign-karigar', $itemId), [
            'karigar_id' => $karigar->id,
            'assign_qty' => 1,
            'issued_gold_wt' => 14.5,
            'issue_date' => '2026-12-23',
            'labour_rate' => 400,
            'labour_type' => 'per_gram',
        ])->assertRedirect(route('orders.index', ['tab' => 'karigar_work']));

        $job = KarigarJob::firstOrFail();
        $this->assertStringContainsString('5,800.00', (string) $job->labour_details);

        // 3. Individual Order Receipt PDF (stream & download)
        $printRes = $this->get(route('orders.print', $orderId))->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $printRes->getContent());

        $pdfDlRes = $this->get(route('orders.pdf', $orderId))->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $pdfDlRes->getContent());

        // 4. Category PDF & XLSX exports
        foreach (['karigar_list', 'all_orders', 'billing_list', 'master_orders'] as $cat) {
            $catPdf = $this->get(route('orders.export.pdf', ['category' => $cat]))->assertStatus(200);
            $this->assertStringStartsWith('%PDF-', (string) $catPdf->getContent());

            $catXlsx = $this->get(route('orders.export.excel', ['category' => $cat]))->assertStatus(200);
            $this->assertStringContainsString(
                'spreadsheetml.sheet',
                (string) $catXlsx->headers->get('content-type')
            );
        }
    }

    public function test_dashboard_data_stays_synchronized_across_tabs_and_mutations(): void
    {
        $karigar = Karigar::create(['name' => 'Ramesh Soni', 'phone' => '9876543200', 'is_active' => true]);

        // Create 3 orders
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson(route('orders.store'), [
                'customer_name' => "Sync Client {$i}",
                'customer_phone' => '987654320'.$i,
                'order_date' => '2026-12-23',
                'items' => [
                    ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'item_name' => "Ring {$i}", 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
                ],
            ])->assertStatus(201);
        }

        $firstItem = CustomerOrderItem::firstOrFail();

        // Assign Karigar via AJAX
        $this->postJson(route('orders.assign-karigar', $firstItem), [
            'karigar_id' => $karigar->id,
            'assign_qty' => 1,
            'issued_gold_wt' => 5,
            'issue_date' => '2026-12-23',
        ])->assertStatus(200)->assertJsonPath('success', true);

        // All Orders tab must still show ALL 3 orders AND consistent counts
        $allRes = $this->getJson(route('orders.dashboard-data', ['tab' => 'all']))
            ->assertStatus(200)
            ->assertJsonPath('data.counts.all', 3)
            ->assertJsonPath('data.counts.karigar_work', 1)
            ->assertJsonPath('data.pagination.total', 3);

        $html = (string) $allRes->json('data.table_html');
        $this->assertStringContainsString('Sync Client 1', $html);
        $this->assertStringContainsString('Sync Client 2', $html);
        $this->assertStringContainsString('Sync Client 3', $html);

        // Karigar Work tab must show exactly 1 order
        $this->getJson(route('orders.dashboard-data', ['tab' => 'karigar_work']))
            ->assertStatus(200)
            ->assertJsonPath('data.counts.all', 3)
            ->assertJsonPath('data.counts.karigar_work', 1)
            ->assertJsonPath('data.pagination.total', 1);
    }

    public function test_urgent_order_sorting_toggle_workflow_and_filter_empty_state(): void
    {
        // Create normal order first, then urgent order
        $normalRes = $this->postJson(route('orders.store'), [
            'customer_name' => 'Normal First',
            'customer_phone' => '9876543281',
            'order_date' => '2026-12-22',
            'is_urgent' => '0',
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'item_name' => 'Ring N', 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(201);

        $urgentRes = $this->postJson(route('orders.store'), [
            'customer_name' => 'Urgent Second',
            'customer_phone' => '9876543282',
            'order_date' => '2026-12-23',
            'is_urgent' => '1',
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'item_name' => 'Ring U', 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(201);

        $normalId = $normalRes->json('data.order.id');
        $urgentId = $urgentRes->json('data.order.id');

        // Urgent order must appear BEFORE Normal order in table_html
        $dash = $this->getJson(route('orders.dashboard-data', ['tab' => 'all']))->assertStatus(200);
        $html = (string) $dash->json('data.table_html');
        $this->assertLessThan(strpos($html, 'Normal First'), strpos($html, 'Urgent Second'));

        // Toggle Urgent -> Normal via Edit without creating duplicate
        $urgentItemId = $urgentRes->json('data.order.items.0.id');
        $this->putJson(route('orders.update', $urgentId), [
            'customer_name' => 'Urgent Second',
            'customer_phone' => '9876543282',
            'order_date' => '2026-12-23',
            'is_urgent' => '0',
            'items' => [
                ['id' => $urgentItemId, 'metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'item_name' => 'Ring U', 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(200);

        $this->assertFalse((bool) CustomerOrder::findOrFail($urgentId)->is_urgent);
        $this->assertSame(2, CustomerOrder::count());

        // Toggle Normal -> Urgent
        $normalItemId = $normalRes->json('data.order.items.0.id');
        $this->putJson(route('orders.update', $normalId), [
            'customer_name' => 'Normal First',
            'customer_phone' => '9876543281',
            'order_date' => '2026-12-22',
            'is_urgent' => '1',
            'items' => [
                ['id' => $normalItemId, 'metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'item_name' => 'Ring N', 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(200);

        $this->assertTrue((bool) CustomerOrder::findOrFail($normalId)->is_urgent);

        // Date filter that matches 0 records must show "No orders match your filters"
        $emptyFilter = $this->getJson(route('orders.dashboard-data', ['tab' => 'all', 'order_date' => '2026-01-01']))
            ->assertStatus(200)
            ->assertJsonPath('data.counts.all', 2)
            ->assertJsonPath('data.pagination.total', 0);

        $this->assertStringContainsString('No orders match your filters', (string) $emptyFilter->json('data.table_html'));
    }
}
