<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\CalculationHelper;
use App\Models\CustomerLedgerEntry;
use App\Models\CustomerOrder;
use App\Models\OrderAdvance;

class PaymentService
{
    public function __construct(
        private readonly LedgerService $ledgerService
    ) {}

    public function recordOrderAdvances(
        CustomerOrder $order,
        int $customerId,
        array $validated,
        bool $isEdit = false
    ): float {
        $paidTotal = 0.0;
        $date = $validated['order_date'];

        if (! $isEdit || array_key_exists('cash_advance', $validated)) {
            $paidTotal += $this->syncCashAdvance($order, $customerId, (float) ($validated['cash_advance'] ?? 0), $date, $isEdit);
        }
        $paidTotal += $this->syncOnlineAdvances($order, $customerId, $validated['online_advances'] ?? [], $date, $isEdit);

        $metalEntries = $validated['metal_entries'] ?? null;

        if (is_array($metalEntries)) {
            $paidTotal += $this->syncMetalEntries($order, $customerId, $metalEntries, $date, $isEdit);
        } else {
            foreach (['gold' => 'Gold', 'silver' => 'Silver'] as $typeKey => $metalLabel) {
                $m = $validated['metal_advances'][$typeKey] ?? null;
                if (! $m) {
                    continue;
                }

                $calc = CalculationHelper::computeMetalAdvance($m);
                if ($calc['gross_wt'] <= 0 && $calc['net_wt'] <= 0 && $calc['fine_wt'] <= 0) {
                    continue;
                }

                $payload = [
                    'customer_id' => $customerId,
                    'amount' => $calc['amount'],
                    'metal_wt' => $calc['fine_wt'],
                    'payment_mode' => $metalLabel,
                    'metal_sub_type' => $m['metal_sub_type'] ?? 'Kacha',
                    'jewellery_type' => $m['jewellery_type'] ?? null,
                    'gross_wt' => $calc['gross_wt'],
                    'net_wt' => $calc['net_wt'],
                    'tunch' => $calc['tunch'],
                    'rate' => $calc['rate'],
                    'payment_date' => $date,
                    'narration' => "{$metalLabel} advance for {$order->order_no}",
                ];

                $existing = $isEdit
                    ? $order->advances()->where('payment_type', $typeKey)->first()
                    : null;

                if ($existing) {
                    $existing->update($payload);
                    $advId = $existing->id;
                } else {
                    $adv = OrderAdvance::create(array_merge($payload, [
                        'customer_order_id' => $order->id,
                        'payment_type' => $typeKey,
                    ]));
                    $advId = $adv->id;
                }

                $this->ledgerService->upsertAdvanceEntry(
                    $customerId,
                    $order->id,
                    $advId,
                    $date,
                    "{$typeKey}_advance",
                    0,
                    $typeKey === 'gold' ? $calc['fine_wt'] : 0,
                    $typeKey === 'silver' ? $calc['fine_wt'] : 0,
                    $metalLabel,
                    null,
                    "{$metalLabel} advance for {$order->order_no}"
                );

                $paidTotal += $calc['amount'];
            }
        }

        $metalWt = round((float) ($validated['metal_advance_wt'] ?? 0), 3);
        $metalType = $validated['metal_advance_type'] ?? 'Gold';
        if ($metalWt > 0 && empty($validated['metal_entries']) && empty($validated['metal_advances']['gold']['net_wt']) && empty($validated['metal_advances']['silver']['net_wt'])) {
            $typeKey = strtolower($metalType);
            $adv = OrderAdvance::create([
                'customer_order_id' => $order->id,
                'customer_id' => $customerId,
                'payment_type' => $typeKey,
                'metal_wt' => $metalWt,
                'payment_mode' => $metalType,
                'payment_date' => $date,
                'narration' => "{$metalType} advance for {$order->order_no}",
            ]);

            $this->ledgerService->upsertAdvanceEntry(
                $customerId,
                $order->id,
                $adv->id,
                $date,
                "{$typeKey}_advance",
                0,
                $metalType === 'Gold' ? $metalWt : 0,
                $metalType === 'Silver' ? $metalWt : 0,
                $metalType,
                null,
                "{$metalType} advance for {$order->order_no}"
            );
        }

        return round($paidTotal, 2);
    }

    private function syncCashAdvance(
        CustomerOrder $order,
        int $customerId,
        float $amount,
        string $date,
        bool $isEdit
    ): float {
        $cashAdv = round(max(0.0, $amount), 2);
        $existing = $isEdit ? $order->advances()->where('payment_type', 'cash')->first() : null;

        if ($cashAdv <= 0) {
            if ($existing) {
                CustomerLedgerEntry::where('unique_key', "order_{$order->id}_adv_{$existing->id}")->delete();
                $existing->delete();
            }

            return 0.0;
        }

        if ($existing) {
            $existing->update([
                'customer_id' => $customerId,
                'amount' => $cashAdv,
                'payment_date' => $date,
            ]);
            $advId = $existing->id;
        } else {
            $adv = OrderAdvance::create([
                'customer_order_id' => $order->id,
                'customer_id' => $customerId,
                'payment_type' => 'cash',
                'amount' => $cashAdv,
                'payment_mode' => 'Cash',
                'payment_date' => $date,
                'narration' => "Cash advance for {$order->order_no}",
            ]);
            $advId = $adv->id;
        }

        $this->ledgerService->upsertAdvanceEntry(
            $customerId,
            $order->id,
            $advId,
            $date,
            'cash_advance',
            $cashAdv,
            0,
            0,
            'Cash',
            null,
            "Cash advance for {$order->order_no}"
        );

        return $cashAdv;
    }

    private function syncOnlineAdvances(
        CustomerOrder $order,
        int $customerId,
        array $onlineAdvances,
        string $date,
        bool $isEdit
    ): float {
        $onlineTotal = 0.0;
        $keptIds = [];

        foreach ($onlineAdvances as $online) {
            $amt = round((float) ($online['amount'] ?? 0), 2);
            if ($amt <= 0) {
                continue;
            }
            $mode = $online['payment_mode'] ?? 'Bank';
            $ref = $online['reference_no'] ?? null;

            $existing = ($isEdit && ! empty($online['id']))
                ? $order->advances()->where('id', $online['id'])->where('payment_type', 'online')->first()
                : null;

            $payload = [
                'customer_id' => $customerId,
                'amount' => $amt,
                'payment_mode' => $mode,
                'reference_no' => $ref,
                'payment_date' => $date,
                'narration' => "Online advance ({$mode}) for {$order->order_no}",
            ];

            if ($existing) {
                $existing->update($payload);
                $advId = $existing->id;
            } else {
                $adv = OrderAdvance::create(array_merge($payload, [
                    'customer_order_id' => $order->id,
                    'payment_type' => 'online',
                ]));
                $advId = $adv->id;
            }

            $keptIds[] = $advId;

            $this->ledgerService->upsertAdvanceEntry(
                $customerId,
                $order->id,
                $advId,
                $date,
                'online_advance',
                $amt,
                0,
                0,
                $mode,
                $ref,
                "Online advance ({$mode}) for {$order->order_no}"
            );

            $onlineTotal += $amt;
        }

        if ($isEdit && ! empty($onlineAdvances)) {
            $removedIds = $order->advances()
                ->where('payment_type', 'online')
                ->whereNotIn('id', $keptIds)
                ->pluck('id');

            foreach ($removedIds as $remId) {
                CustomerLedgerEntry::where('unique_key', "order_{$order->id}_adv_{$remId}")->delete();
                OrderAdvance::where('id', $remId)->delete();
            }
        }

        return round($onlineTotal, 2);
    }

    private function syncMetalEntries(
        CustomerOrder $order,
        int $customerId,
        array $entries,
        string $date,
        bool $isEdit
    ): float {
        $metalPaid = 0.0;
        $keptIds = [];

        foreach ($entries as $idx => $entry) {
            $calc = CalculationHelper::computeMetalAdvance($entry);
            if ($calc['gross_wt'] <= 0 && $calc['net_wt'] <= 0 && $calc['fine_wt'] <= 0) {
                continue;
            }

            $metalLabel = $entry['metal'] === 'Silver' ? 'Silver' : 'Gold';
            $typeKey = strtolower($metalLabel);
            $refNo = $entry['reference_no'] ?? ('MA-'.$order->order_no.'-'.($idx + 1));

            $payload = [
                'customer_id' => $customerId,
                'payment_type' => $typeKey,
                'amount' => $calc['amount'],
                'metal_wt' => $calc['fine_wt'],
                'payment_mode' => $metalLabel,
                'metal_sub_type' => $entry['metal_sub_type'] ?? 'Kacha',
                'jewellery_type' => $entry['jewellery_type'] ?? null,
                'gross_wt' => $calc['gross_wt'],
                'net_wt' => $calc['net_wt'],
                'tunch' => $calc['tunch'],
                'rate' => $calc['rate'],
                'reference_no' => $refNo,
                'payment_date' => $date,
                'narration' => "{$metalLabel} advance for {$order->order_no}",
            ];

            $existing = ($isEdit && ! empty($entry['id']))
                ? $order->advances()->where('id', $entry['id'])->whereIn('payment_type', ['gold', 'silver'])->first()
                : null;

            if ($existing) {
                $existing->update($payload);
                $advId = $existing->id;
            } else {
                $adv = OrderAdvance::create(array_merge($payload, [
                    'customer_order_id' => $order->id,
                ]));
                $advId = $adv->id;
            }

            $keptIds[] = $advId;

            $this->ledgerService->upsertAdvanceEntry(
                $customerId,
                $order->id,
                $advId,
                $date,
                "{$typeKey}_advance",
                0,
                $typeKey === 'gold' ? $calc['fine_wt'] : 0,
                $typeKey === 'silver' ? $calc['fine_wt'] : 0,
                $metalLabel,
                $refNo,
                "{$metalLabel} advance for {$order->order_no}"
            );

            $metalPaid += $calc['amount'];
        }

        if ($isEdit) {
            $removedIds = $order->advances()
                ->whereIn('payment_type', ['gold', 'silver'])
                ->whereNotIn('id', $keptIds)
                ->pluck('id');

            foreach ($removedIds as $remId) {
                CustomerLedgerEntry::where('unique_key', "order_{$order->id}_adv_{$remId}")->delete();
                OrderAdvance::where('id', $remId)->delete();
            }
        }

        return round($metalPaid, 2);
    }
}
