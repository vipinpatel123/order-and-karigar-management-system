<?php

namespace App\Services;

use App\Models\CustomerLedgerEntry;

class LedgerService
{
    public function upsertAdvanceEntry(
        int $customerId,
        int $orderId,
        int $advanceId,
        string $entryDate,
        string $paymentType,
        float $cashCredit,
        float $goldCredit,
        float $silverCredit,
        string $paymentMode,
        ?string $referenceNo,
        string $narration
    ): CustomerLedgerEntry {
        return CustomerLedgerEntry::updateOrCreate(
            ['unique_key' => "order_{$orderId}_adv_{$advanceId}"],
            [
                'customer_id' => $customerId,
                'customer_order_id' => $orderId,
                'entry_date' => $entryDate,
                'payment_type' => $paymentType,
                'cash_credit' => $cashCredit,
                'gold_credit' => $goldCredit,
                'silver_credit' => $silverCredit,
                'payment_mode' => $paymentMode,
                'reference_no' => $referenceNo,
                'narration' => $narration,
            ]
        );
    }
}
