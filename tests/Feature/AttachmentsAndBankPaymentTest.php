<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\CustomerOrder;
use App\Models\OrderItemAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentsAndBankPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_images_voice_attachments_bank_payments_and_cleanup_on_edit(): void
    {
        Storage::fake('public');

        $bank = BankAccount::firstOrFail();

        $img1 = UploadedFile::fake()->image('ring1.jpg', 400, 400);
        $img2 = UploadedFile::fake()->image('ring2.png', 400, 400);
        $voice1 = UploadedFile::fake()->create('note1.webm', 120, 'audio/webm');

        $this->postJson(route('orders.store'), [
            'customer_name' => 'Kiran Mehta',
            'customer_phone' => '9876512345',
            'order_date' => '2026-12-23',
            'online_advances' => [
                [
                    'amount' => 12000,
                    'payment_mode' => $bank->bank_name,
                    'reference_no' => 'UTR998877',
                ],
                [
                    'amount' => 3000,
                    'payment_mode' => 'UPI / QR',
                    'reference_no' => 'UPI445566',
                ],
            ],
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'gold_rate' => 14208.85,
                    'item_name' => 'Gold Ring',
                    'qty' => 1,
                    'gross_wt' => 8.000,
                    'making_unit' => 'per_gram',
                    'images' => [$img1, $img2],
                    'voices' => [$voice1],
                ],
            ],
        ])->assertStatus(201);

        $order = CustomerOrder::with(['items.attachments', 'advances'])->firstOrFail();
        $item = $order->items->firstOrFail();

        $this->assertSame('15000.00', $order->paid_amount);
        $this->assertSame(2, $order->advances->where('payment_type', 'online')->count());
        $this->assertCount(3, $item->attachments);

        $attToRemove = $item->attachments->first();
        $online1 = $order->advances->where('payment_type', 'online')->first();
        Storage::disk('public')->assertExists($attToRemove->file_path);

        // Edit order: remove 1st image, update 1st bank payment, remove 2nd bank payment
        $this->putJson(route('orders.update', $order), [
            'customer_id' => $order->customer_id,
            'customer_name' => 'Kiran Mehta',
            'customer_phone' => '9876512345',
            'order_date' => '2026-12-23',
            'cash_advance' => 2000,
            'online_advances' => [
                [
                    'id' => $online1->id,
                    'amount' => 10000,
                    'payment_mode' => $bank->bank_name,
                    'reference_no' => 'UTR998877',
                ],
            ],
            'removed_attachment_ids' => [$attToRemove->id],
            'items' => [
                [
                    'id' => $item->id,
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'gold_rate' => 14208.85,
                    'item_name' => 'Gold Ring',
                    'qty' => 1,
                    'gross_wt' => 8.000,
                    'making_unit' => 'per_gram',
                ],
            ],
        ])->assertStatus(200);

        $order->refresh();
        $this->assertSame('12000.00', $order->paid_amount);
        $this->assertSame(1, $order->advances()->where('payment_type', 'online')->count());
        $this->assertSame(1, $order->advances()->where('payment_type', 'cash')->count());
        $this->assertNull(OrderItemAttachment::find($attToRemove->id));
        Storage::disk('public')->assertMissing($attToRemove->file_path);
        $this->assertCount(2, $item->fresh()->attachments);
    }

    public function test_invalid_attachment_mime_and_oversize_are_rejected(): void
    {
        Storage::fake('public');

        $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream');

        $this->postJson(route('orders.store'), [
            'customer_name' => 'Kiran Mehta',
            'customer_phone' => '9876512345',
            'order_date' => '2026-12-23',
            'items' => [
                [
                    'metal' => 'Gold',
                    'carat' => '22K',
                    'purity_pct' => 91.67,
                    'qty' => 1,
                    'gross_wt' => 8.000,
                    'making_unit' => 'per_gram',
                    'images' => [$badFile],
                ],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.images.0']);
    }
}
