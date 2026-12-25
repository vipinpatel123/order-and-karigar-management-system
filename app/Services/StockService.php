<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CustomerOrderItem;
use App\Models\InventoryItem;
use App\Models\KarigarJobItem;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function addFromPurchase(
        ?CustomerOrderItem $orderItem,
        string $itemName,
        string $metal,
        string $purity,
        int $qty,
        float $netWt,
        float $fineWt,
        int $purchaseBillId
    ): InventoryItem {
        $sku = $orderItem
            ? "ORD-ITEM-{$orderItem->id}"
            : 'PUR-'.$purchaseBillId.'-'.strtoupper(substr(md5($itemName.$purity), 0, 6));

        $inventory = InventoryItem::where('sku', $sku)->lockForUpdate()->first();
        if (! $inventory) {
            $inventory = InventoryItem::create([
                'sku' => $sku,
                'customer_order_item_id' => $orderItem?->id,
                'item_name' => $itemName,
                'metal' => $metal,
                'purity' => $purity,
                'qty' => 0,
                'gross_wt' => 0,
                'net_wt' => 0,
                'fine_wt' => 0,
                'status' => 'in_stock',
            ]);
        }

        $uniqueKey = "purchase_{$purchaseBillId}_inv_{$inventory->id}";
        if (! StockMovement::where('unique_key', $uniqueKey)->exists()) {
            $inventory->increment('qty', $qty);
            $inventory->increment('net_wt', $netWt);
            $inventory->increment('fine_wt', $fineWt);
            $inventory->update(['status' => 'in_stock']);

            StockMovement::create([
                'inventory_item_id' => $inventory->id,
                'movement_type' => 'in',
                'qty' => $qty,
                'weight' => $netWt,
                'reference_type' => 'purchase_bill',
                'reference_id' => $purchaseBillId,
                'unique_key' => $uniqueKey,
                'remarks' => "Stock added via Purchase Bill #{$purchaseBillId}",
            ]);

            AuditLog::create([
                'action' => 'stock_in',
                'auditable_type' => InventoryItem::class,
                'auditable_id' => $inventory->id,
                'payload' => ['qty' => $qty, 'net_wt' => $netWt, 'purchase_bill_id' => $purchaseBillId],
            ]);
        }

        return $inventory->fresh();
    }

    public function deductForSale(
        CustomerOrderItem $orderItem,
        int $qty,
        float $netWt,
        int $sellBillId
    ): ?InventoryItem {
        $inventory = InventoryItem::where('customer_order_item_id', $orderItem->id)
            ->lockForUpdate()
            ->first();

        if (! $inventory) {
            return null;
        }

        if ($inventory->qty < $qty) {
            throw ValidationException::withMessages([
                'qty' => "Insufficient stock for {$orderItem->item_name}. Available in stock: {$inventory->qty}.",
            ]);
        }

        $uniqueKey = "sell_{$sellBillId}_inv_{$inventory->id}";
        if (! StockMovement::where('unique_key', $uniqueKey)->exists()) {
            $newQty = max(0, $inventory->qty - $qty);
            $inventory->update([
                'qty' => $newQty,
                'net_wt' => max(0, round((float) $inventory->net_wt - $netWt, 3)),
                'status' => $newQty === 0 ? 'sold' : 'in_stock',
            ]);

            StockMovement::create([
                'inventory_item_id' => $inventory->id,
                'movement_type' => 'out',
                'qty' => $qty,
                'weight' => $netWt,
                'reference_type' => 'sell_bill',
                'reference_id' => $sellBillId,
                'unique_key' => $uniqueKey,
                'remarks' => "Stock sold via Sell Bill #{$sellBillId}",
            ]);

            AuditLog::create([
                'action' => 'stock_out',
                'auditable_type' => InventoryItem::class,
                'auditable_id' => $inventory->id,
                'payload' => ['qty' => $qty, 'net_wt' => $netWt, 'sell_bill_id' => $sellBillId],
            ]);
        }

        return $inventory->fresh();
    }

    public function addFromDirectKarigarPurchase(
        KarigarJobItem $jobItem,
        int $qty,
        float $netWt,
        float $fineWt,
        int $purchaseBillId
    ): InventoryItem {
        $sku = "KJ-ITEM-{$jobItem->id}";
        $inventory = InventoryItem::where('sku', $sku)->lockForUpdate()->first();

        if (! $inventory) {
            $inventory = InventoryItem::create([
                'sku' => $sku,
                'karigar_job_item_id' => $jobItem->id,
                'item_name' => $jobItem->item_name,
                'metal' => $jobItem->metal ?: 'Gold',
                'purity' => $jobItem->purity ?: '22K',
                'qty' => 0,
                'gross_wt' => 0,
                'net_wt' => 0,
                'fine_wt' => 0,
                'status' => 'in_stock',
            ]);
        }

        $uniqueKey = "purchase_{$purchaseBillId}_inv_{$inventory->id}";
        if (! StockMovement::where('unique_key', $uniqueKey)->exists()) {
            $inventory->increment('qty', $qty);
            $inventory->increment('net_wt', $netWt);
            $inventory->increment('fine_wt', $fineWt);
            $inventory->update(['status' => 'in_stock']);

            StockMovement::create([
                'inventory_item_id' => $inventory->id,
                'movement_type' => 'in',
                'qty' => $qty,
                'weight' => $netWt,
                'reference_type' => 'purchase_bill',
                'reference_id' => $purchaseBillId,
                'unique_key' => $uniqueKey,
                'remarks' => "Direct Karigar stock added via Purchase Bill #{$purchaseBillId}",
            ]);

            AuditLog::create([
                'action' => 'stock_in',
                'auditable_type' => InventoryItem::class,
                'auditable_id' => $inventory->id,
                'payload' => ['qty' => $qty, 'net_wt' => $netWt, 'purchase_bill_id' => $purchaseBillId, 'karigar_job_item_id' => $jobItem->id],
            ]);
        }

        return $inventory->fresh();
    }

    public function deductForDirectKarigarSale(
        KarigarJobItem $jobItem,
        int $qty,
        float $netWt,
        int $sellBillId
    ): ?InventoryItem {
        $inventory = InventoryItem::where('karigar_job_item_id', $jobItem->id)
            ->lockForUpdate()
            ->first();

        if (! $inventory) {
            return null;
        }

        if ($inventory->qty < $qty) {
            throw ValidationException::withMessages([
                'qty' => "Insufficient stock for {$jobItem->item_name}. Available in stock: {$inventory->qty}.",
            ]);
        }

        $uniqueKey = "sell_{$sellBillId}_inv_{$inventory->id}";
        if (! StockMovement::where('unique_key', $uniqueKey)->exists()) {
            $newQty = max(0, $inventory->qty - $qty);
            $inventory->update([
                'qty' => $newQty,
                'net_wt' => max(0, round((float) $inventory->net_wt - $netWt, 3)),
                'status' => $newQty === 0 ? 'sold' : 'in_stock',
            ]);

            StockMovement::create([
                'inventory_item_id' => $inventory->id,
                'movement_type' => 'out',
                'qty' => $qty,
                'weight' => $netWt,
                'reference_type' => 'sell_bill',
                'reference_id' => $sellBillId,
                'unique_key' => $uniqueKey,
                'remarks' => "Direct Karigar stock sold via Sell Bill #{$sellBillId}",
            ]);
        }

        return $inventory->fresh();
    }

    /**
     * Get available in-stock Gold weight by source (bullion vs kacha).
     *
     * @return array{bullion: float, kacha: float, total: float}
     */
    public function getAvailableGoldStockBySource(): array
    {
        $items = InventoryItem::where('status', 'in_stock')
            ->where('metal', 'Gold')
            ->where('fine_wt', '>', 0)
            ->get();

        $kacha = 0.0;
        $bullion = 0.0;

        foreach ($items as $item) {
            if (stripos((string) $item->item_name, 'kacha') !== false) {
                $kacha += (float) $item->fine_wt;
            } else {
                $bullion += (float) $item->fine_wt;
            }
        }

        return [
            'bullion' => round($bullion, 3),
            'kacha' => round($kacha, 3),
            'total' => round($bullion + $kacha, 3),
        ];
    }

    public function deductForKarigarIssue(
        string $source,
        float $fineWt,
        int $jobId,
        string $jobNo
    ): void {
        if ($fineWt <= 0) {
            return;
        }

        $query = InventoryItem::where('status', 'in_stock')
            ->where('metal', 'Gold')
            ->where('fine_wt', '>', 0)
            ->lockForUpdate();

        if ($source === 'kacha') {
            $query->where('item_name', 'like', '%kacha%');
        } else {
            $query->where('item_name', 'not like', '%kacha%');
        }

        $items = $query->orderBy('id')->get();
        $available = round((float) $items->sum('fine_wt'), 3);

        if ($available < $fineWt) {
            $label = $source === 'kacha' ? 'Kacha Gold' : 'Bullion Gold';
            throw ValidationException::withMessages([
                'deduct_from_stock' => "Insufficient {$label} stock. Available: {$available} g, Required: {$fineWt} g.",
            ]);
        }

        $remaining = $fineWt;
        foreach ($items as $inv) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, (float) $inv->fine_wt);
            $uniqueKey = "karigar_issue_{$jobId}_inv_{$inv->id}";
            if (! StockMovement::where('unique_key', $uniqueKey)->exists()) {
                $newFine = max(0.0, round((float) $inv->fine_wt - $take, 3));
                $inv->update([
                    'fine_wt' => $newFine,
                    'status' => $newFine <= 0.001 ? 'issued' : 'in_stock',
                ]);

                StockMovement::create([
                    'inventory_item_id' => $inv->id,
                    'movement_type' => 'out',
                    'qty' => 0,
                    'weight' => $take,
                    'reference_type' => 'karigar_job',
                    'reference_id' => $jobId,
                    'unique_key' => $uniqueKey,
                    'remarks' => "Issued to Karigar via {$jobNo}",
                ]);
            }
            $remaining = round($remaining - $take, 3);
        }
    }
}
