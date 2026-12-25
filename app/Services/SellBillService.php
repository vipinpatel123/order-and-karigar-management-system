<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\CalculationHelper;
use App\Models\AuditLog;
use App\Models\CustomerLedgerEntry;
use App\Models\CustomerOrderItem;
use App\Models\KarigarJobItem;
use App\Models\SellBill;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SellBillService
{
    public function __construct(
        private readonly StockService $stockService
    ) {}

    public function nextInvoiceNumber(): string
    {
        $nextId = (SellBill::withTrashed()->max('id') ?? 0) + 1;

        return 'INV-'.date('Ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    public function createFromOrder(array $validated): SellBill
    {
        return DB::transaction(function () use ($validated) {
            $orderItem = null;
            $karigarJobItem = null;
            $qty = (int) $validated['qty'];
            $netWt = round((float) $validated['net_wt'], 3);
            $rate = round((float) $validated['rate'], 2);
            $making = round((float) ($validated['making_charges'] ?? 0), 2);

            if (! empty($validated['customer_order_item_id'])) {
                $orderItem = CustomerOrderItem::where('id', $validated['customer_order_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $available = $orderItem->availableForSaleQty();
                if ($available <= 0 || $qty > $available) {
                    throw ValidationException::withMessages([
                        'qty' => "Sell quantity ({$qty}) exceeds available Ready for Sale quantity ({$available}).",
                    ]);
                }
            } elseif (! empty($validated['karigar_job_item_id'])) {
                $karigarJobItem = KarigarJobItem::with('job')
                    ->where('id', $validated['karigar_job_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $available = $karigarJobItem->availableForSaleQty();
                if ($available <= 0 || $qty > $available) {
                    throw ValidationException::withMessages([
                        'qty' => "Sell quantity ({$qty}) exceeds available Ready for Sale quantity ({$available}).",
                    ]);
                }
            }

            $lineTotal = round(($netWt * $rate) + $making, 2);
            $totals = CalculationHelper::computeBillTotals(
                $lineTotal,
                (float) ($validated['gst_pct'] ?? 3.0),
                (float) ($validated['discount'] ?? 0.0)
            );
            $paid = round((float) ($validated['paid_amount'] ?? 0), 2);
            $advanceAdjusted = $orderItem ? round((float) ($orderItem->order->paid_amount ?? 0), 2) : 0.0;
            $balanceDue = max(0.0, round($totals['total_amount'] - $paid - $advanceAdjusted, 2));

            $bill = SellBill::create([
                'invoice_no' => $this->nextInvoiceNumber(),
                'customer_order_id' => $orderItem?->customer_order_id,
                'karigar_job_id' => $karigarJobItem?->karigar_job_id ?? ($validated['karigar_job_id'] ?? null),
                'customer_id' => (int) ($orderItem?->order->customer_id ?? $validated['customer_id']),
                'bill_date' => $validated['bill_date'],
                'subtotal' => $totals['subtotal'],
                'gst_amount' => $totals['gst_amount'],
                'discount' => $totals['discount'],
                'total_amount' => $totals['total_amount'],
                'paid_amount' => $paid,
                'balance_due' => $balanceDue,
                'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                'notes' => $validated['notes'] ?? null,
            ]);

            $bill->items()->create([
                'customer_order_item_id' => $orderItem?->id,
                'karigar_job_item_id' => $karigarJobItem?->id,
                'item_name' => trim((string) $validated['item_name']),
                'metal' => $orderItem?->metal ?? $karigarJobItem?->metal ?? ($validated['metal'] ?? 'Gold'),
                'purity' => $orderItem?->purity ?? $karigarJobItem?->purity ?? ($validated['purity'] ?? '22K'),
                'qty' => $qty,
                'net_wt' => $netWt,
                'rate' => $rate,
                'making_charges' => $making,
                'line_total' => $lineTotal,
            ]);

            if ($orderItem) {
                $this->stockService->deductForSale($orderItem, $qty, $netWt, $bill->id);

                $orderItem->update([
                    'sold_qty' => $orderItem->sold_qty + $qty,
                    'sell_bill_id' => $bill->id,
                ]);
                // Keep delivery confirmation as a separate workflow step
                $orderItem->order->syncStatusFromItems();
            } elseif ($karigarJobItem) {
                $this->stockService->deductForDirectKarigarSale($karigarJobItem, $qty, $netWt, $bill->id);

                $karigarJobItem->update([
                    'sold_qty' => $karigarJobItem->sold_qty + $qty,
                    'sell_bill_id' => $bill->id,
                ]);
                $karigarJobItem->job->syncDirectStatusFromItems();
            }

            CustomerLedgerEntry::updateOrCreate(
                ['unique_key' => "sell_bill_{$bill->id}"],
                [
                    'customer_id' => $bill->customer_id,
                    'customer_order_id' => $bill->customer_order_id,
                    'entry_date' => $validated['bill_date'],
                    'payment_type' => 'sell_bill',
                    'cash_debit' => $totals['total_amount'],
                    'cash_credit' => $paid,
                    'payment_mode' => $bill->payment_mode,
                    'narration' => "Sell Bill {$bill->invoice_no}",
                ]
            );

            AuditLog::create([
                'action' => 'sell_bill_created',
                'auditable_type' => SellBill::class,
                'auditable_id' => $bill->id,
                'payload' => ['invoice_no' => $bill->invoice_no, 'order_item_id' => $orderItem?->id, 'qty' => $qty],
            ]);

            return $bill->load(['items', 'customer', 'order']);
        });
    }
}
