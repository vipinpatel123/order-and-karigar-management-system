<?php

namespace App\Services;

use App\Helpers\CalculationHelper;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use App\Models\OrderDelivery;
use App\Models\OrderItemAttachment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly CommonService $commonService,
        private readonly PaymentService $paymentService
    ) {}

    public function createOrder(array $validated, Request $request): CustomerOrder
    {
        $actionType = $validated['action_type'] ?? 'submit';
        $isDraft = $actionType === 'draft';
        $isUrgent = ! empty($validated['is_urgent']) || $actionType === 'urgent';
        $uploadedPaths = [];

        try {
            return DB::transaction(function () use ($validated, $request, $isDraft, $isUrgent, &$uploadedPaths) {
                $customerId = $this->commonService->resolveOrCreateCustomer($validated);

                $order = CustomerOrder::create([
                    'order_no' => $this->commonService->nextOrderNumber(),
                    'customer_id' => $customerId,
                    'order_date' => $validated['order_date'],
                    'due_date' => $validated['due_date'] ?? null,
                    'status' => $isDraft ? 'draft' : 'new',
                    'is_draft' => $isDraft,
                    'is_urgent' => $isUrgent,
                    'notes' => $validated['notes'] ?? null,
                    'other_charges' => round((float) ($validated['other_charges'] ?? 0), 2),
                    'is_estimate' => true,
                ]);

                $itemsSubtotal = $this->saveOrderItems($order, $validated['items'], $request, $isDraft, $uploadedPaths);
                $totalAmount = round($itemsSubtotal + (float) $order->other_charges, 2);

                $paidAmount = $this->paymentService->recordOrderAdvances($order, $customerId, $validated);
                $balanceDue = max(0, round($totalAmount - $paidAmount, 2));

                $order->update([
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'balance_due' => $balanceDue,
                ]);

                return $order->load(['customer', 'items', 'advances']);
            });
        } catch (\Throwable $e) {
            if (! empty($uploadedPaths)) {
                Storage::disk('public')->delete($uploadedPaths);
            }
            throw $e;
        }
    }

    public function updateOrder(CustomerOrder $order, array $validated, Request $request): CustomerOrder
    {
        $actionType = $validated['action_type'] ?? 'submit';
        $isDraft = $actionType === 'draft';
        $isUrgent = ! empty($validated['is_urgent']) || $actionType === 'urgent';
        $uploadedPaths = [];

        try {
            return DB::transaction(function () use ($order, $validated, $request, $isDraft, $isUrgent, &$uploadedPaths) {
                $lockedOrder = CustomerOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();
                $customerId = $this->commonService->resolveOrCreateCustomer($validated);

                $lockedOrder->update([
                    'customer_id' => $customerId,
                    'order_date' => $validated['order_date'],
                    'due_date' => $validated['due_date'] ?? null,
                    'status' => $isDraft ? 'draft' : ($lockedOrder->status === 'draft' ? 'new' : $lockedOrder->status),
                    'is_draft' => $isDraft,
                    'is_urgent' => $isUrgent,
                    'notes' => $validated['notes'] ?? null,
                    'other_charges' => round((float) ($validated['other_charges'] ?? 0), 2),
                ]);

                $itemsSubtotal = $this->syncOrderItemsOnEdit($lockedOrder, $validated['items'], $request, $isDraft, $uploadedPaths);
                $this->deleteRemovedAttachments($lockedOrder, $validated['removed_attachment_ids'] ?? []);
                $totalAmount = round($itemsSubtotal + (float) $lockedOrder->other_charges, 2);

                $this->paymentService->recordOrderAdvances($lockedOrder, $customerId, $validated, true);
                $totalPaid = round((float) $lockedOrder->advances()->sum('amount'), 2);

                $lockedOrder->update([
                    'total_amount' => $totalAmount,
                    'paid_amount' => $totalPaid,
                    'balance_due' => max(0, round($totalAmount - $totalPaid, 2)),
                ]);

                return $lockedOrder->load(['customer', 'items', 'advances']);
            });
        } catch (\Throwable $e) {
            if (! empty($uploadedPaths)) {
                Storage::disk('public')->delete($uploadedPaths);
            }
            throw $e;
        }
    }

    public function softDeleteOrder(CustomerOrder $order): void
    {
        if ($order->karigarJobs()->exists() || $order->items()->where(fn ($q) => $q->where('purchased_qty', '>', 0)->orWhere('sold_qty', '>', 0))->exists()) {
            throw ValidationException::withMessages([
                'delete' => 'Cannot delete order because karigar jobs or billing records already exist.',
            ]);
        }

        DB::transaction(function () use ($order) {
            $order->items()->delete();
            $order->delete();
        });
    }

    public function restoreOrder(int $id): CustomerOrder
    {
        $order = CustomerOrder::onlyTrashed()->with(['items' => fn ($q) => $q->withTrashed()])->findOrFail($id);

        return DB::transaction(function () use ($order) {
            $order->restore();
            $order->items()->onlyTrashed()->restore();
            $order->syncStatusFromItems();

            return $order->load(['customer', 'items']);
        });
    }

    public function confirmDelivery(CustomerOrderItem $item, array $validated): OrderDelivery
    {
        return DB::transaction(function () use ($item, $validated) {
            $lockedItem = CustomerOrderItem::where('id', $item->id)->lockForUpdate()->firstOrFail();
            $remaining = $lockedItem->remainingDeliveryQty();

            if ($remaining <= 0) {
                throw ValidationException::withMessages([
                    'deliver_qty' => 'No sold quantity is pending delivery. Complete Sell Billing first.',
                ]);
            }

            if ((int) $validated['deliver_qty'] > $remaining) {
                throw ValidationException::withMessages([
                    'deliver_qty' => "Delivery quantity cannot exceed pending sold quantity ({$remaining}).",
                ]);
            }

            $delivery = OrderDelivery::create([
                'delivery_no' => $this->commonService->nextDeliveryNumber(),
                'customer_order_id' => $lockedItem->customer_order_id,
                'customer_order_item_id' => $lockedItem->id,
                'delivered_qty' => (int) $validated['deliver_qty'],
                'delivery_date' => $validated['delivery_date'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $newDelivered = $lockedItem->delivered_qty + (int) $validated['deliver_qty'];
            $isCompleted = $newDelivered >= $lockedItem->qty && $lockedItem->sold_qty >= $lockedItem->qty;

            $lockedItem->update([
                'delivered_qty' => $newDelivered,
                'status' => $isCompleted ? 'delivery_completed' : $lockedItem->status,
            ]);

            $lockedItem->order->syncStatusFromItems();

            return $delivery;
        });
    }

    public function filteredOrdersQuery(Request $request): Builder
    {
        $query = CustomerOrder::with([
            'customer',
            'advances',
            'items.attachments',
            'items.karigar',
            'items.karigarJobs.karigar',
            'items.karigarJobs.materialIssues',
            'items.karigarJobs.workReceipts',
            'items.deliveries',
        ])->orderByDesc('is_urgent')->latest('id');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('order_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items', function ($iq) use ($search) {
                        $iq->where('item_name', 'like', "%{$search}%")
                            ->orWhere('karigar_job_no', 'like', "%{$search}%")
                            ->orWhereHas('karigar', fn ($kq) => $kq->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        if ($orderDate = trim((string) $request->query('order_date', ''))) {
            try {
                $query->whereDate('order_date', Carbon::parse($orderDate)->format('Y-m-d'));
            } catch (\Throwable) {
            }
        }

        if ($deliveryDate = trim((string) $request->query('delivery_date', ''))) {
            try {
                $query->whereDate('due_date', Carbon::parse($deliveryDate)->format('Y-m-d'));
            } catch (\Throwable) {
            }
        }

        if ($karigarId = $request->query('karigar_id')) {
            $query->whereHas('items', fn ($iq) => $iq->where('karigar_id', $karigarId));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $tab = $request->query('tab', 'all');
        if ($tab === 'karigar_work') {
            $query->whereHas('items', fn ($iq) => $iq->where('status', 'karigar_work'));
        } elseif ($tab === 'purchase_pending') {
            $query->whereHas('items', fn ($iq) => $iq->where('status', 'purchase_pending'));
        } elseif ($tab === 'ready_for_sale') {
            $query->whereHas('items', fn ($iq) => $iq->whereColumn('purchased_qty', '>', 'sold_qty')->orWhereColumn('sold_qty', '>', 'delivered_qty'));
        } elseif ($tab === 'delivery_completed') {
            $query->where('status', 'delivery_completed');
        }

        return $query;
    }

    public function buildSummaryData(Request $request): array
    {
        $query = CustomerOrder::with([
            'customer',
            'items.karigar',
            'items.karigarJobs.materialIssues',
            'items.karigarJobs.workReceipts',
            'advances',
        ]);

        $this->commonService->applyPopupFilters($query, $request, 'order_date');
        $orders = $query->get();

        $totalOrders = $orders->count();
        $deliveredOrders = $orders->where('status', 'delivery_completed')->count();
        $activeOrders = $totalOrders - $deliveredOrders;
        $totalValue = round((float) $orders->sum('total_amount'), 2);
        $receivedAmount = round((float) $orders->sum('paid_amount'), 2);
        $pendingDue = round((float) $orders->sum('balance_due'), 2);

        $urgentOrders = $orders->where('is_urgent', true)->where('status', '!=', 'delivery_completed')->count();
        $today = now()->startOfDay();
        $inThreeDays = now()->addDays(3)->endOfDay();
        $dueIn3Days = $orders->filter(fn ($o) => $o->status !== 'delivery_completed' && $o->due_date && $o->due_date->between($today, $inThreeDays))->count();

        $goldWithKarigars = 0.0;
        $silverWithKarigars = 0.0;
        $karigarMap = [];

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $isSilver = strcasecmp((string) $item->metal, 'Silver') === 0;
                foreach ($item->karigarJobs as $job) {
                    $issuedFine = 0.0;
                    $returnedFine = 0.0;
                    foreach ($job->materialIssues as $issue) {
                        if ($issue->issue_type === 'issue') {
                            $issuedFine += (float) $issue->fine_wt;
                        } else {
                            $returnedFine += (float) $issue->fine_wt;
                        }
                    }
                    $receivedFine = (float) $job->workReceipts->sum('fine_wt');
                    $pendingFine = max(0.0, round($issuedFine - $returnedFine - $receivedFine, 3));

                    if ($job->status !== 'completed') {
                        if ($isSilver) {
                            $silverWithKarigars += $pendingFine;
                        } else {
                            $goldWithKarigars += $pendingFine;
                        }
                    }

                    $kName = $job->karigar?->name ?? 'Unassigned';
                    if (! isset($karigarMap[$kName])) {
                        $karigarMap[$kName] = [
                            'karigar' => $kName,
                            'pending_items' => 0,
                            'received' => 0,
                            'fine_pending' => 0.0,
                        ];
                    }
                    $karigarMap[$kName]['pending_items'] += $job->remainingQty();
                    $karigarMap[$kName]['received'] += (int) $job->received_qty;
                    $karigarMap[$kName]['fine_pending'] = round($karigarMap[$kName]['fine_pending'] + $pendingFine, 3);
                }
            }
        }

        $stages = [
            ['key' => 'all', 'label' => 'All Orders', 'filter' => fn ($o) => true],
            ['key' => 'karigar_work', 'label' => 'Karigar Work', 'filter' => fn ($o) => $o->status === 'karigar_work'],
            ['key' => 'purchase_pending', 'label' => 'Purchase Pending', 'filter' => fn ($o) => $o->status === 'purchase_pending'],
            ['key' => 'ready_for_sale', 'label' => 'Ready for Sale', 'filter' => fn ($o) => $o->status === 'ready_for_sale'],
            ['key' => 'delivery_completed', 'label' => 'Delivered', 'filter' => fn ($o) => $o->status === 'delivery_completed'],
        ];

        $stageRows = [];
        foreach ($stages as $st) {
            $subset = $orders->filter($st['filter']);
            $stageRows[] = [
                'stage' => $st['label'],
                'key' => $st['key'],
                'orders' => $subset->count(),
                'items' => $subset->sum(fn ($o) => $o->items->sum('qty')),
                'gross' => round((float) $subset->sum(fn ($o) => $o->items->sum('gross_wt')), 3),
                'fine' => round((float) $subset->sum(fn ($o) => $o->items->sum('fine_wt')), 3),
                'total' => round((float) $subset->sum('total_amount'), 2),
                'paid' => round((float) $subset->sum('paid_amount'), 2),
                'balance' => round((float) $subset->sum('balance_due'), 2),
            ];
        }

        $metalRows = [];
        foreach (['Gold', 'Silver'] as $metalName) {
            $mOrders = $orders->filter(fn ($o) => $o->items->contains(fn ($i) => strcasecmp((string) $i->metal, $metalName) === 0));
            $mFine = $mOrders->sum(fn ($o) => $o->items->filter(fn ($i) => strcasecmp((string) $i->metal, $metalName) === 0)->sum('fine_wt'));
            $metalRows[] = [
                'metal' => $metalName,
                'orders' => $mOrders->count(),
                'fine' => round((float) $mFine, 3),
                'total' => round((float) $mOrders->sum('total_amount'), 2),
                'balance' => round((float) $mOrders->sum('balance_due'), 2),
            ];
        }

        return [
            'deleted_count' => CustomerOrder::onlyTrashed()->count(),
            'cards' => [
                'total_orders' => $totalOrders,
                'active_orders' => $activeOrders,
                'delivered_orders' => $deliveredOrders,
                'total_value' => $totalValue,
                'received_amount' => $receivedAmount,
                'pending_due' => $pendingDue,
            ],
            'live_status' => [
                'active_orders' => $activeOrders,
                'urgent_orders' => $urgentOrders,
                'due_in_3_days' => $dueIn3Days,
                'gold_with_karigars' => round($goldWithKarigars, 3),
                'silver_with_karigars' => round($silverWithKarigars, 3),
            ],
            'stage_wise' => $stageRows,
            'karigar_wise' => array_values($karigarMap),
            'metal_wise' => $metalRows,
        ];
    }

    public function buildDeletedData(Request $request): array
    {
        $baseQuery = CustomerOrder::onlyTrashed()->with([
            'customer',
            'items' => fn ($q) => $q->withTrashed(),
        ]);

        $this->commonService->applyPopupFilters($baseQuery, $request, 'deleted_at');

        $allMatching = (clone $baseQuery)->get();
        $goldFine = 0.0;
        $silverFine = 0.0;
        foreach ($allMatching as $ord) {
            foreach ($ord->items as $it) {
                if (strcasecmp((string) $it->metal, 'Silver') === 0) {
                    $silverFine += (float) $it->fine_wt;
                } else {
                    $goldFine += (float) $it->fine_wt;
                }
            }
        }

        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $paginated = $baseQuery->latest('deleted_at')->paginate($perPage);

        $rows = [];
        $startNo = ($paginated->currentPage() - 1) * $paginated->perPage();
        foreach ($paginated->items() as $idx => $ord) {
            $firstItem = $ord->items->first();
            $rows[] = [
                'sno' => $startNo + $idx + 1,
                'id' => $ord->id,
                'order_no' => $ord->order_no,
                'deleted_on' => $ord->deleted_at?->format('d M Y, h:i A'),
                'customer_name' => $ord->customer?->name ?? '—',
                'customer_phone' => $ord->customer?->phone ?? '',
                'product' => $firstItem ? ($firstItem->item_name.' ('.$ord->items->sum('qty').' pcs)') : '—',
                'was_in' => ucwords(str_replace('_', ' ', $ord->status)),
                'fine_wt' => number_format((float) $ord->items->sum('fine_wt'), 3).' g',
                'total' => round((float) $ord->total_amount, 2),
                'advance' => round((float) $ord->paid_amount, 2),
                'status' => ucwords(str_replace('_', ' ', $ord->status)),
                'is_urgent' => (bool) $ord->is_urgent,
                'restore_url' => route('orders.restore', $ord->id),
            ];
        }

        return [
            'summary_count' => CustomerOrder::count(),
            'cards' => [
                'deleted_orders' => $allMatching->count(),
                'total_value' => round((float) $allMatching->sum('total_amount'), 2),
                'advance_received' => round((float) $allMatching->sum('paid_amount'), 2),
                'gold_fine' => round($goldFine, 3),
                'silver_fine' => round($silverFine, 3),
                'urgent_orders' => $allMatching->where('is_urgent', true)->count(),
            ],
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
        ];
    }

    private function saveOrderItems(CustomerOrder $order, array $items, Request $request, bool $isDraft, array &$uploadedPaths = []): float
    {
        $subtotal = 0.0;

        foreach ($items as $idx => $item) {
            $metrics = CalculationHelper::computeOrderItemMetrics($item);
            $photoPath = $request->hasFile("items.{$idx}.photo")
                ? $request->file("items.{$idx}.photo")->store('order-items', 'public')
                : null;
            if ($photoPath) {
                $uploadedPaths[] = $photoPath;
            }

            $caratVal = ($item['metal'] === 'Silver' && empty($item['carat'])) ? '—' : (string) ($item['carat'] ?? '');
            $purityLabel = ($item['metal'] === 'Silver' && empty($item['carat']))
                ? ((string) ($item['purity_pct'] ?? 99.90).'%')
                : $caratVal;

            $orderItem = $order->items()->create(array_merge($metrics, [
                'metal' => $item['metal'],
                'carat' => $caratVal,
                'purity' => $purityLabel,
                'jewellery_type' => $item['jewellery_type'] ?? null,
                'category' => $item['jewellery_type'] ?? null,
                'item_name' => trim((string) (($item['item_name'] ?? null) ?: (($item['jewellery_type'] ?? null) ?: 'Custom Jewellery'))),
                'size' => $item['size'] ?? null,
                'qty' => (int) $item['qty'],
                'item_remark' => $item['item_remark'] ?? null,
                'photo_path' => $photoPath,
                'status' => $isDraft ? 'draft' : 'new',
            ]));

            $this->storeItemAttachments($orderItem, $idx, $request, $uploadedPaths);

            $subtotal += $metrics['estimated_amount'];
        }

        return round($subtotal, 2);
    }

    private function syncOrderItemsOnEdit(CustomerOrder $order, array $items, Request $request, bool $isDraft, array &$uploadedPaths = []): float
    {
        $subtotal = 0.0;
        $keptIds = [];

        foreach ($items as $idx => $item) {
            $metrics = CalculationHelper::computeOrderItemMetrics($item);
            $caratVal = ($item['metal'] === 'Silver' && empty($item['carat'])) ? '—' : (string) ($item['carat'] ?? '');
            $purityLabel = ($item['metal'] === 'Silver' && empty($item['carat']))
                ? ((string) ($item['purity_pct'] ?? 99.90).'%')
                : $caratVal;

            $payload = array_merge($metrics, [
                'metal' => $item['metal'],
                'carat' => $caratVal,
                'purity' => $purityLabel,
                'jewellery_type' => $item['jewellery_type'] ?? null,
                'category' => $item['jewellery_type'] ?? null,
                'item_name' => trim((string) (($item['item_name'] ?? null) ?: (($item['jewellery_type'] ?? null) ?: 'Custom Jewellery'))),
                'size' => $item['size'] ?? null,
                'qty' => (int) $item['qty'],
                'item_remark' => $item['item_remark'] ?? null,
            ]);

            if (! empty($item['id'])) {
                $existing = $order->items()->where('id', $item['id'])->first();
                if ($existing) {
                    $payload['qty'] = max((int) $item['qty'], (int) $existing->assigned_qty);
                    $payload['status'] = $isDraft ? 'draft' : ($existing->status === 'draft' ? 'new' : $existing->status);
                    $existing->update($payload);
                    $this->storeItemAttachments($existing, $idx, $request, $uploadedPaths);
                    $keptIds[] = $existing->id;
                    $subtotal += $metrics['estimated_amount'];

                    continue;
                }
            }

            $payload['status'] = $isDraft ? 'draft' : 'new';
            $created = $order->items()->create($payload);
            $this->storeItemAttachments($created, $idx, $request, $uploadedPaths);
            $keptIds[] = $created->id;
            $subtotal += $metrics['estimated_amount'];
        }

        $order->items()
            ->whereNotIn('id', $keptIds)
            ->where('assigned_qty', 0)
            ->where('purchased_qty', 0)
            ->where('sold_qty', 0)
            ->delete();

        return round($subtotal, 2);
    }

    private function storeItemAttachments(CustomerOrderItem $orderItem, int $idx, Request $request, array &$uploadedPaths = []): void
    {
        $firstImagePath = $orderItem->photo_path;

        foreach ($request->file("items.{$idx}.images", []) as $imgFile) {
            if (! $imgFile || ! $imgFile->isValid()) {
                continue;
            }
            $path = $imgFile->store('order-attachments/images', 'public');
            $uploadedPaths[] = $path;
            if (! $firstImagePath) {
                $firstImagePath = $path;
            }
            $orderItem->attachments()->create([
                'attachment_type' => 'image',
                'file_path' => $path,
                'original_name' => $imgFile->getClientOriginalName(),
                'mime_type' => $imgFile->getClientMimeType(),
                'file_size' => $imgFile->getSize() ?: 0,
            ]);
        }

        if ($firstImagePath && $firstImagePath !== $orderItem->photo_path) {
            $orderItem->update(['photo_path' => $firstImagePath]);
        }

        foreach ($request->file("items.{$idx}.voices", []) as $voiceFile) {
            if (! $voiceFile || ! $voiceFile->isValid()) {
                continue;
            }
            $path = $voiceFile->store('order-attachments/voices', 'public');
            $uploadedPaths[] = $path;
            $orderItem->attachments()->create([
                'attachment_type' => 'voice',
                'file_path' => $path,
                'original_name' => $voiceFile->getClientOriginalName(),
                'mime_type' => $voiceFile->getClientMimeType(),
                'file_size' => $voiceFile->getSize() ?: 0,
            ]);
        }
    }

    private function deleteRemovedAttachments(CustomerOrder $order, array $removedIds): void
    {
        if (empty($removedIds)) {
            return;
        }

        $itemIds = $order->items()->pluck('id');
        $attachments = OrderItemAttachment::whereIn('customer_order_item_id', $itemIds)
            ->whereIn('id', $removedIds)
            ->get();

        foreach ($attachments as $att) {
            Storage::disk('public')->delete($att->file_path);
            $att->delete();
        }
    }
}
