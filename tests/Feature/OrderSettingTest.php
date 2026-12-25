<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\OrderSetting;
use App\Services\OrderSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_settings_page_validation_save_numbering_preview_and_pdf(): void
    {
        Storage::fake('public');

        // 1. Settings page loads
        $this->get(route('orders.settings.index'))
            ->assertStatus(200)
            ->assertSee('Order Setting')
            ->assertSee('A4 Sheet / Voucher')
            ->assertSee('Thermal (80mm)');

        // 2. Validation: 0 columns or >6 columns for thermal fails
        $this->putJson(route('orders.settings.update'), [
            'default_format' => 'thermal',
            'receipt_title' => 'ORDER RECEIPT',
            'enabled_columns' => [],
            'shop_name' => 'Test Shop',
            'order_prefix' => 'ORD',
            'number_padding' => 4,
            'next_order_number' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors(['enabled_columns']);

        $this->putJson(route('orders.settings.update'), [
            'default_format' => 'thermal',
            'receipt_title' => 'ORDER RECEIPT',
            'enabled_columns' => ['item_name', 'carat_purity', 'qty', 'size', 'gross_wt', 'less_wt', 'net_wt'],
            'shop_name' => 'Test Shop',
            'order_prefix' => 'ORD',
            'number_padding' => 4,
            'next_order_number' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors(['enabled_columns']);

        // 3. Valid save with logo, status formats, numbering & terms
        $logo = UploadedFile::fake()->image('shop-logo.png', 100, 100);
        $this->putJson(route('orders.settings.update'), [
            'default_format' => 'a4',
            'status_formats' => [
                'pending' => 'default',
                'karigar_work' => 'thermal',
                'purchase_pending' => 'default',
                'ready_for_sale' => 'default',
                'delivery_completed' => 'a4',
            ],
            'receipt_title' => 'GOLD ORDER SLIP',
            'show_shop_header' => '1',
            'show_order_remark' => '1',
            'show_advance_balance' => '1',
            'show_signature_lines' => '1',
            'show_urgent_tag' => '1',
            'enabled_columns' => ['item_name', 'carat_purity', 'qty', 'gross_wt', 'fine_wt', 'amount'],
            'logo' => $logo,
            'show_logo' => '1',
            'shop_name' => 'Shree Jewellers',
            'shop_address' => 'Sarafa Bazar, Indore',
            'shop_phone' => '9876543210',
            'shop_email' => 'info@shreejewellers.in',
            'shop_gstin' => '23ABCDE1234F1Z5',
            'header_color' => '#FF7900',
            'footer_text' => 'Thank you for visiting',
            'order_prefix' => 'JWL',
            'number_separator' => '-',
            'number_padding' => 5,
            'next_order_number' => 10,
            'terms_conditions' => "No return\nSubject to Indore jurisdiction",
            'declaration_text' => 'E & O.E',
            'show_terms' => '1',
            'show_declaration' => '1',
            'show_customer_signature' => '1',
            'show_authorised_signature' => '1',
            'show_cash_due' => '1',
            'show_gold_due' => '1',
            'show_silver_due' => '1',
            'show_advance_breakdown' => '1',
            'thank_you_message' => 'Visit again!',
            'security_mpin' => '4826',
        ])->assertStatus(200)->assertJsonPath('success', true)->assertJsonPath('data.next_order_preview', 'JWL-00010');

        $saved = OrderSetting::firstOrFail();
        $this->assertSame('GOLD ORDER SLIP', $saved->receipt_title);
        $this->assertNotNull($saved->logo_path);
        $this->assertNotNull($saved->security_mpin_hash);
        $this->assertNotSame('4826', $saved->security_mpin_hash);

        // 4. Next created order uses JWL-00010
        $orderRes = $this->postJson(route('orders.store'), [
            'customer_name' => 'Setting Client',
            'customer_phone' => '9876543299',
            'order_date' => '2026-12-23',
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'item_name' => 'Gold Ring', 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(201);

        $order = CustomerOrder::findOrFail($orderRes->json('data.order.id'));
        $this->assertSame('JWL-00010', $order->order_no);

        // 5. Live preview endpoint returns valid PDF without DB writes
        $prevPdf = $this->get(route('orders.settings.preview', [
            'default_format' => 'thermal',
            'receipt_title' => 'UNSAVED PREVIEW',
        ]))->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $prevPdf->getContent());

        // 6. Status-wise thermal receipt PDF works for karigar_work
        $order->update(['status' => 'karigar_work']);
        $thermalPdf = $this->get(route('orders.print', $order))->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $thermalPdf->getContent());

        // 7. Tagline > 5 words fails validation
        $this->putJson(route('orders.settings.update'), [
            'default_format' => 'a4',
            'receipt_title' => 'ORDER RECEIPT',
            'enabled_columns' => ['item_name', 'amount'],
            'shop_tagline' => 'One two three four five six',
            'order_prefix' => 'ORD',
            'number_padding' => 5,
            'next_order_number' => 20,
        ])->assertStatus(422)->assertJsonValidationErrors(['shop_tagline']);

        // 8. Financial Year numbering + watermark + tagline + due_balance_format + signature
        $sig = UploadedFile::fake()->image('auth-sig.png', 120, 40);
        $fyRes = $this->putJson(route('orders.settings.update'), [
            'default_format' => 'a4',
            'receipt_title' => 'ORDER RECEIPT',
            'enabled_columns' => ['item_name', 'carat_purity', 'qty', 'gross_wt', 'fine_wt', 'amount'],
            'logo_demo' => 'gold_ring',
            'signature' => $sig,
            'watermark_demo' => 'diamond',
            'watermark_opacity' => 12,
            'shop_tagline' => 'Purity is our motto',
            'numbering_mode' => 'financial_year',
            'order_prefix' => 'ORD',
            'number_padding' => 5,
            'next_order_number' => 25,
            'fy_format' => 'full',
            'due_balance_format' => 'metal_only',
            'security_mpin' => '4826',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $expectedFy = app(OrderSettingService::class)->indianFinancialYear('full');
        $this->assertSame("ORD/{$expectedFy}/00025", $fyRes->json('data.next_order_preview'));

        $fyOrder = $this->postJson(route('orders.store'), [
            'customer_name' => 'FY Client',
            'customer_phone' => '9876543288',
            'order_date' => '2026-12-23',
            'items' => [
                ['metal' => 'Gold', 'carat' => '22K', 'purity_pct' => 91.67, 'item_name' => 'Gold Ring', 'qty' => 1, 'gross_wt' => 5, 'making_unit' => 'per_gram'],
            ],
        ])->assertStatus(201);

        $this->assertSame("ORD/{$expectedFy}/00025", $fyOrder->json('data.order.order_no'));
    }

    public function test_mpin_verification_prevents_bypass_and_rejects_wrong_mpin(): void
    {
        // Direct API save without MPIN -> 422
        $this->putJson(route('orders.settings.update'), [
            'default_format' => 'a4',
            'receipt_title' => 'NO MPIN',
            'enabled_columns' => ['item_name', 'amount'],
            'order_prefix' => 'ORD',
            'number_padding' => 5,
            'next_order_number' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors(['security_mpin']);

        // First-time setup with 2580
        $this->putJson(route('orders.settings.update'), [
            'default_format' => 'a4',
            'receipt_title' => 'SECURED RECEIPT',
            'enabled_columns' => ['item_name', 'amount'],
            'order_prefix' => 'ORD',
            'number_padding' => 5,
            'next_order_number' => 1,
            'security_mpin' => '2580',
        ])->assertStatus(200)->assertJsonMissing(['security_mpin_hash']);

        // Wrong MPIN -> 422 and DB unchanged
        $this->putJson(route('orders.settings.update'), [
            'default_format' => 'thermal',
            'receipt_title' => 'HACKED',
            'enabled_columns' => ['item_name', 'amount'],
            'order_prefix' => 'ORD',
            'number_padding' => 5,
            'next_order_number' => 1,
            'security_mpin' => '9999',
        ])->assertStatus(422)->assertJsonValidationErrors(['security_mpin']);

        $this->assertSame('SECURED RECEIPT', OrderSetting::firstOrFail()->receipt_title);
    }
}
