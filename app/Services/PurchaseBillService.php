<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\CalculationHelper;
use App\Models\AuditLog;
use App\Models\CustomerOrderItem;
use App\Models\KarigarJobItem;
use App\Models\KarigarLedgerEntry;
use App\Models\PurchaseBill;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseBillService
{
    public function __construct(
        private readonly StockService $stockService
    ) {}

    public function nextBillNumber(): string
    {
        $nextId = (PurchaseBill::withTrashed()->max('id') ?? 0) + 1;

        return 'PB-'.date('Ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    public function createFromOrder(array $validated): PurchaseBill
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

                $eligible = $orderItem->remainingPurchaseQty();
                if ($eligible <= 0 || $qty > $eligible) {
                    throw ValidationException::withMessages([
                        'qty' => "Purchase quantity ({$qty}) exceeds pending eligible quantity ({$eligible}).",
                    ]);
                }
            } elseif (! empty($validated['karigar_job_item_id'])) {
                $karigarJobItem = KarigarJobItem::with('job')
                    ->where('id', $validated['karigar_job_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $eligible = $karigarJobItem->remainingPurchaseQty();
                if ($eligible <= 0 || $qty > $eligible) {
                    throw ValidationException::withMessages([
                        'qty' => "Purchase quantity ({$qty}) exceeds pending eligible quantity ({$eligible}).",
                    ]);
                }
            }

            $lineTotal = round(($netWt * $rate) + $making, 2);
            $totals = CalculationHelper::computeBillTotals(
                $lineTotal,
                (float) ($validated['gst_pct'] ?? 3.0),
                (float) ($validated['discount'] ?? 0.0)
            );

            $bill = PurchaseBill::create([
                'bill_no' => $this->nextBillNumber(),
                'customer_order_id' => $orderItem?->customer_order_id,
                'karigar_job_id' => $karigarJobItem?->karigar_job_id ?? ($validated['karigar_job_id'] ?? null),
                'karigar_id' => $orderItem?->karigar_id ?? $karigarJobItem?->job?->karigar_id ?? ($validated['karigar_id'] ?? null),
                'karigar_job_no' => $orderItem?->karigar_job_no ?? $karigarJobItem?->job?->job_no ?? ($validated['karigar_job_no'] ?? null),
                'supplier_name' => trim((string) $validated['supplier_name']),
                'bill_date' => $validated['bill_date'],
                'subtotal' => $totals['subtotal'],
                'gst_amount' => $totals['gst_amount'],
                'discount' => $totals['discount'],
                'total_amount' => $totals['total_amount'],
                'paid_amount' => round((float) ($validated['paid_amount'] ?? 0), 2),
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

            $purityPct = (float) ($orderItem?->purity_pct ?: $karigarJobItem?->purity_pct ?: CalculationHelper::extractPurityPercent((string) ($validated['purity'] ?? '22K')));
            $fineWt = round($netWt * ($purityPct / 100), 3);

            if ($karigarJobItem) {
                $this->stockService->addFromDirectKarigarPurchase(
                    $karigarJobItem,
                    $qty,
                    $netWt,
                    $fineWt,
                    $bill->id
                );
                $karigarJobItem->update([
                    'purchased_qty' => $karigarJobItem->purchased_qty + $qty,
                    'purchase_bill_id' => $bill->id,
                ]);
                $karigarJobItem->job->syncDirectStatusFromItems();

                if ($bill->karigar_id) {
                    KarigarLedgerEntry::updateOrCreate(
                        ['unique_key' => "purchase_bill_{$bill->id}"],
                        [
                            'karigar_id' => $bill->karigar_id,
                            'karigar_job_id' => $karigarJobItem->karigar_job_id,
                            'entry_type' => 'purchase',
                            'metal' => $karigarJobItem->metal,
                            'gross_wt' => $netWt,
                            'fine_wt' => $fineWt,
                            'cash_amount' => $totals['total_amount'],
                            'direction' => 'credit',
                            'entry_date' => $validated['bill_date'],
                            'remarks' => "Purchase Bill {$bill->bill_no}",
                        ]
                    );
                }
            } else {
                $this->stockService->addFromPurchase(
                    $orderItem,
                    trim((string) $validated['item_name']),
                    $orderItem?->metal ?? ($validated['metal'] ?? 'Gold'),
                    $orderItem?->purity ?? ($validated['purity'] ?? '22K'),
                    $qty,
                    $netWt,
                    $fineWt,
                    $bill->id
                );
            }

            if ($orderItem) {
                $newPurchased = $orderItem->purchased_qty + $qty;
                $orderItem->update([
                    'purchased_qty' => $newPurchased,
                    'purchase_bill_id' => $bill->id,
                    'status' => 'ready_for_sale',
                ]);
                $orderItem->order->syncStatusFromItems();
            }

            AuditLog::create([
                'action' => 'purchase_bill_created',
                'auditable_type' => PurchaseBill::class,
                'auditable_id' => $bill->id,
                'payload' => ['bill_no' => $bill->bill_no, 'order_item_id' => $orderItem?->id, 'qty' => $qty],
            ]);

            return $bill->load(['items', 'order']);
        });
    }
}
