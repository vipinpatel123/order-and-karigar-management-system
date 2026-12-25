<?php

namespace App\Services;

use App\Helpers\CommonHelper;
use App\Models\Customer;
use App\Models\KarigarJob;
use App\Models\KarigarWorkReceipt;
use App\Models\OrderDelivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CommonService
{
    public function __construct(
        private readonly ?OrderSettingService $orderSettingService = null
    ) {}

    public function nextOrderNumber(): string
    {
        return ($this->orderSettingService ?? app(OrderSettingService::class))->generateSafeNextOrderNumber();
    }

    public function previewNextOrderNumber(): string
    {
        return ($this->orderSettingService ?? app(OrderSettingService::class))->nextOrderNumberPreview();
    }

    public function nextKarigarJobNumber(): string
    {
        $nextJobId = (KarigarJob::max('id') ?? 0) + 1;

        return 'KJ-'.date('Ymd').'-'.str_pad((string) $nextJobId, 4, '0', STR_PAD_LEFT);
    }

    public function nextWorkReceiptNumber(): string
    {
        $nextRcptId = (KarigarWorkReceipt::max('id') ?? 0) + 1;

        return 'KWR-'.date('Ymd').'-'.str_pad((string) $nextRcptId, 4, '0', STR_PAD_LEFT);
    }

    public function nextDeliveryNumber(): string
    {
        $nextDelId = (OrderDelivery::max('id') ?? 0) + 1;

        return 'DEL-'.date('Ymd').'-'.str_pad((string) $nextDelId, 4, '0', STR_PAD_LEFT);
    }

    public function resolveOrCreateCustomer(array $validated): int
    {
        $phone = CommonHelper::normalizeIndianPhone($validated['customer_phone'] ?? '');
        $name = trim((string) ($validated['customer_name'] ?? ''));

        if (! empty($validated['customer_id'])) {
            $customer = Customer::findOrFail($validated['customer_id']);
            if ($name !== '' && $phone !== '') {
                $customer->update([
                    'name' => $name,
                    'phone' => $phone,
                ]);
            }

            return $customer->id;
        }

        $customer = Customer::firstOrCreate(
            ['phone' => $phone],
            [
                'name' => $name,
                'address' => $validated['customer_address'] ?? null,
            ]
        );

        return $customer->id;
    }

    public function applyPopupFilters(Builder $query, Request $request, string $dateColumn): void
    {
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('order_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $range = $request->query('date_range', 'all');
        if ($range === 'today') {
            $query->whereDate($dateColumn, now()->toDateString());
        } elseif ($range === '7days') {
            $query->where($dateColumn, '>=', now()->subDays(7)->startOfDay());
        } elseif ($range === 'month') {
            $query->whereYear($dateColumn, now()->year)->whereMonth($dateColumn, now()->month);
        }

        if ($metal = $request->query('metal')) {
            $query->whereHas('items', fn ($iq) => $iq->withTrashed()->where('metal', $metal));
        }

        if ($payType = $request->query('payment_type')) {
            $query->whereHas('advances', fn ($aq) => $aq->where('payment_type', $payType));
        }

        if ($request->boolean('urgent_only')) {
            $query->where('is_urgent', true);
        }
    }
}
