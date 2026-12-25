<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Karigar;
use App\Models\KarigarJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KarigarModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_karigar_dashboard_and_ajax_data_render(): void
    {
        $this->get('/karigar')
            ->assertOk()
            ->assertSee('Karigar Work Jobs')
            ->assertSee('Issued CD Gold')
            ->assertSee('Open Pending Gold (CD)')
            ->assertSee('Issued Work Jobs')
            ->assertSee('Rows per page:');

        $this->getJson('/karigar/data')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['counts', 'summary', 'table_html', 'cards_html', 'pagination_html']]);
    }

    public function test_karigar_phone_validation_enforces_indian_mobile(): void
    {
        $this->postJson('/karigar/karigars', [
            'name' => 'Invalid Karigar',
            'phone' => '5123456789',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);

        $this->postJson('/karigar/karigars', [
            'name' => 'Valid Karigar',
            'phone' => '9876543210',
            'specialty' => 'Ring Making',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['karigar', 'karigar_code', 'next_karigar_code']]);

        // Duplicate mobile number must be rejected
        $this->postJson('/karigar/karigars', [
            'name' => 'Duplicate Phone Karigar',
            'phone' => '9876543210',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_complete_direct_karigar_workflow_from_assign_to_sell(): void
    {
        Storage::fake('public');

        $karigar = Karigar::create([
            'name' => 'Suresh Soni',
            'phone' => '9826012345',
            'specialty' => 'Bangles',
            'is_active' => true,
        ]);

        // 1. Purity > 100 must be rejected
        $this->postJson('/karigar/jobs', [
            'karigar_id' => $karigar->id,
            'issue_date' => '2026-12-23',
            'items' => [[
                'metal' => 'Gold',
                'carat' => '22K',
                'purity_pct' => 105,
                'item_name' => 'Gold Kada',
                'qty' => 2,
                'gross_wt' => 20.0,
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.purity_pct']);

        // 2. Create Direct Karigar Job with 1 item, Cash + Gold Metal Advance, and image
        $res = $this->postJson('/karigar/jobs', [
            'karigar_id' => $karigar->id,
            'issue_date' => '2026-12-23',
            'expected_completion_date' => '2026-12-30',
            'is_urgent' => true,
            'cash_advance' => 5000,
            'metal_advances' => [[
                'metal' => 'Gold',
                'metal_type' => 'Kacha',
                'gross_wt' => 10.0,
                'net_wt' => 10.0,
                'tunch_pct' => 99.5,
                'rate_per_gm' => 7500,
            ]],
            'items' => [[
                'metal' => 'Gold',
                'carat' => '22K',
                'purity_pct' => 91.67,
                'metal_rate' => 7200,
                'jewellery_type' => 'Bangle',
                'item_name' => 'Gold Kada',
                'qty' => 2,
                'gross_wt' => 20.0,
                'less_wt' => 0.5,
                'wastage_pct' => 2.0,
                'making_charges' => 500,
                'making_unit' => 'per_gram',
                'labour_charges' => 1000,
            ]],
            'images' => [UploadedFile::fake()->image('design.jpg')],
        ]);

        $res->assertCreated()->assertJsonPath('success', true);
        $jobId = $res->json('data.job.id');
        $job = KarigarJob::with('items')->findOrFail($jobId);
        $item = $job->items->first();

        // Verify Work Jobs table row with Direct badge, three-dot action menu & item view
        $tableHtml = (string) $this->getJson('/karigar/data?status=open')
            ->assertOk()
            ->json('data.table_html');
        $this->assertStringContainsString('Direct', $tableHtml);
        $this->assertStringContainsString('ju-row-action-dropdown', $tableHtml);
        $this->assertStringContainsString('erp-three-dot-btn', $tableHtml);
        $this->assertStringContainsString('kj-action-view', $tableHtml);
        $this->assertStringContainsString('kj-action-view-items', $tableHtml);

        $this->assertNull($job->customer_order_id);
        $this->assertSame('direct', $job->job_source);
        $this->assertSame('karigar_work', $job->status);
        $this->assertTrue($job->is_urgent);
        $this->assertCount(1, $job->attachments);

        // 3. Receive Work (full 2 pcs -> status becomes purchase_pending)
        $this->postJson("/karigar/jobs/{$job->id}/receive", [
            'karigar_job_item_id' => $item->id,
            'received_qty' => 2,
            'gross_wt' => 20.0,
            'stone_wt' => 0.5,
            'tunch' => 91.67,
            'wastage_pct' => 2.0,
            'labour_amount' => 1200,
            'receipt_date' => '2026-12-24',
        ])->assertOk()->assertJsonPath('success', true);

        $job->refresh();
        $this->assertSame('purchase_pending', $job->status);

        // 4. Purchase Bill via existing PurchaseBillController -> status becomes ready_for_sale + Inventory created
        $this->postJson('/purchases', [
            'karigar_job_id' => $job->id,
            'karigar_job_item_id' => $item->id,
            'karigar_id' => $karigar->id,
            'karigar_job_no' => $job->job_no,
            'supplier_name' => $karigar->name,
            'bill_date' => '2026-12-25',
            'item_name' => $item->item_name,
            'metal' => 'Gold',
            'purity' => '22K',
            'qty' => 2,
            'net_wt' => 19.5,
            'rate' => 7200,
            'making_charges' => 1200,
        ])->assertCreated()->assertJsonPath('success', true);

        $job->refresh();
        $this->assertSame('ready_for_sale', $job->status);
        $inv = InventoryItem::where('karigar_job_item_id', $item->id)->first();
        $this->assertNotNull($inv);
        $this->assertSame(2, $inv->qty);

        // 5. Sell Bill via existing SellBillController -> status becomes completed + Inventory deducted
        $customer = Customer::create([
            'name' => 'Walkin Buyer',
            'phone' => '9876501234',
        ]);

        $this->postJson('/sales', [
            'karigar_job_id' => $job->id,
            'karigar_job_item_id' => $item->id,
            'customer_id' => $customer->id,
            'bill_date' => '2026-12-26',
            'item_name' => $item->item_name,
            'metal' => 'Gold',
            'purity' => '22K',
            'qty' => 2,
            'net_wt' => 19.5,
            'rate' => 7600,
            'making_charges' => 2500,
            'paid_amount' => 100000,
        ])->assertCreated()->assertJsonPath('success', true);

        $job->refresh();
        $inv->refresh();
        $this->assertSame('completed', $job->status);
        $this->assertSame(0, $inv->qty);
        $this->assertSame('sold', $inv->status);

        // 6. Ledger, Print Slip, Export PDF & XLSX
        $this->getJson("/karigar/{$karigar->id}/ledger")->assertOk()->assertJsonPath('success', true);
        $this->get("/karigar/jobs/{$job->id}/print")->assertOk();
        $this->get('/karigar/export/pdf')->assertOk();
        $this->get('/karigar/export/xlsx')->assertOk();
    }

    public function test_gold_settlement_vouchers_recovery_labour_account_and_reports(): void
    {
        $karigar = Karigar::create([
            'name' => 'Mahesh Verma',
            'phone' => '9876541122',
            'is_active' => true,
        ]);

        // 1. Create Direct Job with 11-column grid (Gross 20, Less 1, Stone 1 => Net 18, Tunch 91.67 => Fine 16.501, CD Purity 99.50)
        $jobRes = $this->postJson('/karigar/jobs', [
            'karigar_id' => $karigar->id,
            'issue_date' => '2026-12-23',
            'items' => [[
                'metal' => 'Gold',
                'carat' => '22K',
                'purity_pct' => 91.67,
                'cd_purity' => 99.50,
                'item_name' => 'Necklace',
                'qty' => 1,
                'gross_wt' => 20.0,
                'less_wt' => 1.0,
                'stone_wt' => 1.0,
                'wastage_pct' => 2.0,
                'labour_charges' => 3000,
            ]],
        ])->assertCreated();

        $jobId = $jobRes->json('data.job.id');
        $job = KarigarJob::with('items')->findOrFail($jobId);
        $item = $job->items->first();
        $this->assertEquals(18.000, (float) $item->net_wt);
        $this->assertEquals(16.861, (float) $item->fine_wt);

        // 2. Receive Work with unused metal & scrap return
        $this->postJson("/karigar/jobs/{$job->id}/receive", [
            'karigar_job_item_id' => $item->id,
            'received_qty' => 1,
            'gross_wt' => 18.0,
            'stone_wt' => 1.0,
            'tunch' => 91.67,
            'wastage_pct' => 0,
            'unused_metal_wt' => 0.5,
            'scrap_wt' => 0.2,
            'labour_amount' => 3000,
            'receipt_date' => '2026-12-23',
        ])->assertOk();

        // 3. Gold Settlement
        $this->getJson("/karigar/jobs/{$job->id}/gold-settlement")->assertOk()->assertJsonPath('success', true);
        $this->postJson("/karigar/jobs/{$job->id}/gold-settlement", [
            'settlement_date' => '2026-12-23',
            'cd_purity' => 99.50,
            'agreed_wastage_wt' => 0.36,
            'settlement_mode' => 'metal',
        ])->assertCreated()->assertJsonPath('success', true);

        // 4. Advance Voucher (Regular & Emergency) + Recovery + Over-recovery prevention
        $vRes = $this->postJson('/karigar/vouchers', [
            'karigar_id' => $karigar->id,
            'karigar_job_id' => $job->id,
            'voucher_date' => '2026-12-23',
            'voucher_type' => 'emergency_fund',
            'amount' => 2000,
            'payment_mode' => 'Cash',
            'narration' => 'Medical emergency advance',
        ])->assertCreated();
        $voucherId = $vRes->json('data.voucher.id');

        $this->postJson("/karigar/vouchers/{$voucherId}/recover", [
            'recovery_date' => '2026-12-23',
            'amount' => 2500,
            'recovery_method' => 'cash',
        ])->assertStatus(422);

        $this->postJson("/karigar/vouchers/{$voucherId}/recover", [
            'recovery_date' => '2026-12-23',
            'amount' => 500,
            'recovery_method' => 'cash',
        ])->assertCreated();

        // 5. Labour Settlement with Voucher Deduction
        $this->postJson("/karigar/jobs/{$job->id}/labour-settlement", [
            'payment_date' => '2026-12-23',
            'calc_basis' => 'fixed',
            'total_labour' => 3000,
            'other_charges' => 0,
            'voucher_id' => $voucherId,
            'advance_recovery' => 1500,
            'paid_amount' => 1500,
            'payment_mode' => 'Cash',
        ])->assertCreated();

        // 6. Karigar Account (3 tabs) & Reports
        $this->getJson("/karigar/{$karigar->id}/account")
            ->assertOk()
            ->assertJsonStructure(['data' => ['job_history', 'gold_settlements', 'advance_vouchers']]);

        $this->getJson('/karigar/reports?type=outstanding_advance')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_karigar_work_sidebar_and_four_submodule_pages_render(): void
    {
        $this->get('/karigar')
            ->assertOk()
            ->assertSee('Karigar Work')
            ->assertSee('Work Jobs')
            ->assertSee('Issue Work')
            ->assertSee('Advance &amp; Emergency', false)
            ->assertSee('Karigar Report');

        $this->get('/karigar/issue-work')
            ->assertOk()
            ->assertSee('Issue Karigar Work')
            ->assertSee('Gold &amp; CD Calculation Formulas', false)
            ->assertSee('Deduct from Shop Gold Stock');

        $this->get('/karigar/advance-emergency')
            ->assertOk()
            ->assertSee('Advance &amp; Emergency Fund Ledger', false)
            ->assertSee('TOTAL ISSUED')
            ->assertSee('EMERGENCY OUTSTANDING');

        $this->get('/karigar/karigar-report')
            ->assertOk()
            ->assertSee('Karigar-Wise Work &amp; Ledger Report', false)
            ->assertSee('CLOSED GOLD SETTLEMENT')
            ->assertSee('Karigar Summary');

        $k = Karigar::create([
            'name' => 'Report Karigar',
            'phone' => '9876543219',
            'is_active' => true,
        ]);

        $this->getJson('/karigar/reports?view_mode=till_date')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['totals', 'rows', 'table_html']]);

        $this->get("/karigar/{$k->id}/account-page")
            ->assertOk()
            ->assertSee('Job History')
            ->assertSee('Gold Settlement')
            ->assertSee('Advance Ledger');
    }

    public function test_issue_work_formula_example_and_stock_deduction(): void
    {
        $karigar = Karigar::create([
            'name' => 'Karan Soni',
            'phone' => '9876543211',
            'is_active' => true,
        ]);

        // Insufficient Bullion Gold stock must fail
        $this->postJson('/karigar/jobs', [
            'karigar_id' => $karigar->id,
            'issue_date' => '2026-12-24',
            'stock_source' => 'bullion',
            'deduct_from_stock' => true,
            'items' => [[
                'metal' => 'Gold',
                'purity_pct' => 92.0,
                'wastage_pct' => 4.0,
                'cd_purity' => 99.50,
                'item_name' => 'Gold Chain',
                'qty' => 1,
                'gross_wt' => 100.0,
                'less_wt' => 3.0,
                'stone_wt' => 2.0,
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors(['deduct_from_stock']);

        // Add Bullion Gold stock and issue work matching the reference example (95g net -> 91.200g fine -> 91.658g CD)
        $inv = InventoryItem::create([
            'sku' => 'BULLION-GOLD-01',
            'item_name' => 'Bullion Gold Bar',
            'metal' => 'Gold',
            'purity' => '24K',
            'qty' => 1,
            'gross_wt' => 100.0,
            'net_wt' => 100.0,
            'fine_wt' => 100.0,
            'status' => 'in_stock',
        ]);

        $res = $this->postJson('/karigar/jobs', [
            'karigar_id' => $karigar->id,
            'issue_date' => '2026-12-24',
            'stock_source' => 'bullion',
            'deduct_from_stock' => true,
            'items' => [[
                'metal' => 'Gold',
                'purity_pct' => 92.0,
                'wastage_pct' => 4.0,
                'cd_purity' => 99.50,
                'item_name' => 'Gold Chain',
                'qty' => 1,
                'gross_wt' => 100.0,
                'less_wt' => 3.0,
                'stone_wt' => 2.0,
            ]],
        ])->assertCreated();

        $job = KarigarJob::with('items')->findOrFail($res->json('data.job.id'));
        $item = $job->items->first();
        $this->assertEquals(95.000, (float) $item->net_wt);
        $this->assertEquals(91.200, (float) $item->fine_wt);
        $this->assertEquals(91.658, (float) $item->cd_wt);

        $inv->refresh();
        $this->assertEquals(8.800, (float) $inv->fine_wt);
    }

    public function test_multi_item_cd_purities_partial_receipts_and_duplicate_settlement_guards(): void
    {
        $karigar = Karigar::create([
            'name' => 'Prakash Soni',
            'phone' => '9876509876',
            'is_active' => true,
        ]);

        // Multi-item job testing 99.50%, 99.90%, and 99.99% CD purities
        $res = $this->postJson('/karigar/jobs', [
            'karigar_id' => $karigar->id,
            'issue_date' => '2026-12-25',
            'items' => [
                [
                    'metal' => 'Gold',
                    'purity_pct' => 92.0,
                    'wastage_pct' => 0,
                    'cd_purity' => 99.50,
                    'item_name' => 'Ring',
                    'qty' => 10,
                    'gross_wt' => 100.0,
                ],
                [
                    'metal' => 'Gold',
                    'purity_pct' => 91.67,
                    'wastage_pct' => 0,
                    'cd_purity' => 99.90,
                    'item_name' => 'Chain',
                    'qty' => 2,
                    'gross_wt' => 50.0,
                ],
                [
                    'metal' => 'Gold',
                    'purity_pct' => 75.0,
                    'wastage_pct' => 0,
                    'cd_purity' => 99.99,
                    'item_name' => 'Pendant',
                    'qty' => 1,
                    'gross_wt' => 20.0,
                ],
            ],
        ])->assertCreated();

        $job = KarigarJob::with('items')->findOrFail($res->json('data.job.id'));
        $this->assertCount(3, $job->items);
        $ringItem = $job->items[0];
        $chainItem = $job->items[1];
        $pendantItem = $job->items[2];

        // Verify all 3 CD Purity calculations
        $this->assertEquals(round((92.0 * 100) / 99.50, 3), (float) $ringItem->cd_wt);
        $this->assertEquals(round((45.835 * 100) / 99.90, 3), (float) $chainItem->cd_wt);
        $this->assertEquals(round((15.0 * 100) / 99.99, 3), (float) $pendantItem->cd_wt);

        // Partial receipt 1: 4 PCS of 10
        $this->postJson("/karigar/jobs/{$job->id}/receive", [
            'karigar_job_item_id' => $ringItem->id,
            'received_qty' => 4,
            'gross_wt' => 40.0,
            'stone_wt' => 0,
            'tunch' => 92.0,
            'receipt_date' => '2026-12-25',
        ])->assertOk();

        // Gold settlement must fail while pieces remain pending
        $this->postJson("/karigar/jobs/{$job->id}/gold-settlement", [
            'settlement_date' => '2026-12-25',
            'cd_purity' => 99.50,
            'settlement_mode' => 'metal',
        ])->assertStatus(422);

        // Excess receipt (7 > 6 remaining) must fail
        $this->postJson("/karigar/jobs/{$job->id}/receive", [
            'karigar_job_item_id' => $ringItem->id,
            'received_qty' => 7,
            'gross_wt' => 70.0,
            'tunch' => 92.0,
            'receipt_date' => '2026-12-25',
        ])->assertStatus(422);

        // Receive remaining 6 PCS + chain + pendant
        $this->postJson("/karigar/jobs/{$job->id}/receive", [
            'karigar_job_item_id' => $ringItem->id,
            'received_qty' => 6,
            'gross_wt' => 58.0,
            'tunch' => 92.0,
            'unused_metal_wt' => 1.0,
            'scrap_wt' => 0.5,
            'receipt_date' => '2026-12-25',
        ])->assertOk();
        $this->postJson("/karigar/jobs/{$job->id}/receive", [
            'karigar_job_item_id' => $chainItem->id,
            'received_qty' => 2,
            'gross_wt' => 50.0,
            'tunch' => 91.67,
            'receipt_date' => '2026-12-25',
        ])->assertOk();
        $this->postJson("/karigar/jobs/{$job->id}/receive", [
            'karigar_job_item_id' => $pendantItem->id,
            'received_qty' => 1,
            'gross_wt' => 20.0,
            'tunch' => 75.0,
            'receipt_date' => '2026-12-25',
        ])->assertOk();

        // Now Gold Settlement succeeds once
        $this->postJson("/karigar/jobs/{$job->id}/gold-settlement", [
            'settlement_date' => '2026-12-25',
            'cd_purity' => 99.50,
            'settlement_mode' => 'metal',
        ])->assertCreated();

        // Duplicate Gold Settlement must be rejected
        $this->postJson("/karigar/jobs/{$job->id}/gold-settlement", [
            'settlement_date' => '2026-12-25',
            'cd_purity' => 99.50,
            'settlement_mode' => 'metal',
        ])->assertStatus(422);

        // Verify As-of-Date & Date-Range report modes
        $this->getJson('/karigar/reports?view_mode=as_of_date&as_of_date=2026-12-25')->assertOk()->assertJsonPath('success', true);
        $this->getJson('/karigar/reports?view_mode=date_range&from_date=2026-12-01&to_date=2026-12-31')->assertOk()->assertJsonPath('success', true);
    }
}
