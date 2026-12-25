    <div class="erp-table-card">
        <div class="table-responsive">
            <table class="table erp-premium-table mb-0" id="ordersExportTable">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Item Details</th>
                        <th>Karigar</th>
                        <th>Qty / Weight</th>
                        <th>Order Date</th>
                        <th>Delivery Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th class="text-end no-print">Actions</th>
                    </tr>
                </thead>
                <tbody id="orderManagementTableBody">
                    @php $hasRows = false; @endphp
                    @foreach ($orders as $order)
                        @foreach ($order->items as $item)
                            @php
                                $hasRows = true;
                                $stages = ['all'];
                                if ($item->status === 'karigar_work' || ($item->assigned_qty > 0 && $item->received_qty < $item->assigned_qty)) {
                                    $stages[] = 'karigar_work';
                                }
                                if ($item->status === 'purchase_pending' || ($item->received_qty > 0 && $item->remainingPurchaseQty() > 0)) {
                                    $stages[] = 'purchase_pending';
                                }
                                if ($item->availableForSaleQty() > 0 || $item->remainingDeliveryQty() > 0) {
                                    $stages[] = 'ready_for_sale';
                                }
                                if ($item->status === 'delivery_completed') {
                                    $stages[] = 'delivery_completed';
                                }

                                $itemAttachments = $item->attachments->map(fn ($att) => [
                                    'id' => $att->id,
                                    'type' => $att->attachment_type,
                                    'url' => asset('storage/' . $att->file_path),
                                    'name' => $att->original_name ?? basename($att->file_path),
                                ])->values();

                                $jobsPayload = $item->karigarJobs->map(function ($job) use ($itemAttachments) {
                                    return [
                                        'id' => $job->id,
                                        'job_no' => $job->job_no,
                                        'karigar_name' => $job->karigar?->name,
                                        'assigned_qty' => $job->assigned_qty,
                                        'received_qty' => $job->received_qty,
                                        'remaining_qty' => $job->remainingQty(),
                                        'issued_wt' => $job->issued_wt,
                                        'issue_date' => $job->issue_date?->format('d M Y'),
                                        'expected_completion_date' => $job->expected_completion_date?->format('d M Y') ?? 'â€”',
                                        'labour_details' => $job->labour_details ?? 'â€”',
                                        'status' => ucwords($job->status),
                                        'attachments' => $itemAttachments,
                                        'issue_material_url' => route('orders.jobs.issue-material', $job),
                                        'complete_url' => route('orders.jobs.complete', $job),
                                        'issues' => $job->materialIssues->map(fn ($m) => [
                                            'type' => ucwords(str_replace('_', ' ', $m->issue_type)),
                                            'material' => $m->material_name,
                                            'gross_wt' => $m->gross_wt,
                                            'purity' => $m->purity,
                                            'fine_wt' => $m->fine_wt,
                                            'date' => $m->issue_date?->format('d M Y'),
                                        ])->values(),
                                        'receipts' => $job->workReceipts->map(fn ($r) => [
                                            'receipt_no' => $r->receipt_no,
                                            'qty' => $r->received_qty,
                                            'gross_wt' => $r->gross_wt,
                                            'net_wt' => $r->net_wt,
                                            'fine_wt' => $r->fine_wt,
                                            'cd_wt' => $r->cd_wt,
                                            'labour' => $r->labour_amount,
                                            'date' => $r->receipt_date?->format('d M Y'),
                                        ])->values(),
                                    ];
                                })->values();

                                $editPayload = [
                                    'print_url' => route('orders.print', $order),
                                    'order_id' => $order->id,
                                    'order_no' => $order->order_no,
                                    'customer_id' => $order->customer_id,
                                    'customer_name' => $order->customer->name,
                                    'customer_phone' => $order->customer->phone,
                                    'order_date' => $order->order_date?->format('Y-m-d'),
                                    'due_date' => $order->due_date?->format('Y-m-d') ?? '',
                                    'notes' => $order->notes ?? '',
                                    'other_charges' => $order->other_charges,
                                    'cash_advance' => (float) $order->advances->where('payment_type', 'cash')->sum('amount'),
                                    'online_advances' => $order->advances->where('payment_type', 'online')->map(fn ($a) => [
                                        'id' => $a->id,
                                        'amount' => $a->amount,
                                        'payment_mode' => $a->payment_mode,
                                        'reference_no' => $a->reference_no ?? '',
                                    ])->values(),
                                    'update_url' => route('orders.update', $order),
                                    'metal_entries' => $order->advances->whereIn('payment_type', ['gold', 'silver'])->map(fn ($a) => [
                                        'id' => $a->id,
                                        'metal' => $a->payment_type === 'silver' ? 'Silver' : 'Gold',
                                        'metal_sub_type' => $a->metal_sub_type ?? 'Kacha',
                                        'jewellery_type' => $a->jewellery_type ?? '',
                                        'gross_wt' => $a->gross_wt,
                                        'net_wt' => $a->net_wt,
                                        'tunch' => $a->tunch,
                                        'rate' => $a->rate,
                                        'fine_wt' => $a->metal_wt,
                                        'amount' => $a->amount,
                                    ])->values(),
                                    'items' => $order->items->map(fn ($it) => [
                                        'id' => $it->id,
                                        'metal' => $it->metal,
                                        'carat' => $it->carat,
                                        'purity_pct' => $it->purity_pct,
                                        'gold_rate' => $it->gold_rate,
                                        'jewellery_type' => $it->jewellery_type,
                                        'item_name' => $it->item_name,
                                        'size' => $it->size,
                                        'qty' => $it->qty,
                                        'item_remark' => $it->item_remark,
                                        'gross_wt' => $it->gross_wt,
                                        'less_wt' => $it->less_wt,
                                        'wastage_pct' => $it->wastage_pct,
                                        'making_charges' => $it->making_charges,
                                        'making_unit' => $it->making_unit,
                                        'labour_amount' => $it->labour_amount,
                                        'attachments' => $it->attachments->map(fn ($att) => [
                                            'id' => $att->id,
                                            'type' => $att->attachment_type,
                                            'url' => asset('storage/' . $att->file_path),
                                            'name' => $att->original_name ?? basename($att->file_path),
                                        ])->values(),
                                    ])->values(),
                                ];

                                $detailPayload = [
                                    'print_url' => route('orders.print', $order),
                                    'pdf_url' => route('orders.pdf', $order),
                                    'order_id' => $order->id,
                                    'order_no' => $order->order_no,
                                    'is_urgent' => (bool) $order->is_urgent,
                                    'order_date' => $order->order_date?->format('Y-m-d'),
                                    'order_date_display' => $order->order_date?->format('d M Y'),
                                    'due_date' => $order->due_date?->format('Y-m-d') ?? '',
                                    'due_date_display' => $order->due_date?->format('d M Y') ?? 'â€”',
                                    'customer_name' => $order->customer->name,
                                    'customer_phone' => $order->customer->phone,
                                    'item_id' => $item->id,
                                    'item_name' => $item->item_name,
                                    'metal' => $item->metal,
                                    'carat' => $item->carat,
                                    'purity_pct' => $item->purity_pct,
                                    'category' => $item->category ?? '',
                                    'purity' => $item->purity,
                                    'gross_wt' => number_format((float) $item->gross_wt, 3),
                                    'fine_wt' => number_format((float) $item->fine_wt, 3),
                                    'expected_wt' => number_format((float) $item->expected_wt, 3),
                                    'qty' => $item->qty,
                                    'assigned_qty' => $item->assigned_qty,
                                    'received_qty' => $item->received_qty,
                                    'purchased_qty' => $item->purchased_qty,
                                    'sold_qty' => $item->sold_qty,
                                    'delivered_qty' => $item->delivered_qty,
                                    'rate' => $item->rate,
                                    'estimated_amount' => number_format((float) $item->estimated_amount, 2),
                                    'total_amount' => number_format((float) $order->total_amount, 2),
                                    'paid_amount' => number_format((float) $order->paid_amount, 2),
                                    'balance_due' => number_format((float) $order->balance_due, 2),
                                    'cash_advance' => number_format((float) $order->advances->where('payment_type', 'cash')->sum('amount'), 2),
                                    'online_advances' => $order->advances->where('payment_type', 'online')->map(fn ($a) => [
                                        'amount' => number_format((float) $a->amount, 2),
                                        'mode' => $a->payment_mode ?? 'Bank',
                                        'ref' => $a->reference_no ?? '',
                                    ])->values(),
                                    'metal_advances' => $order->advances->whereIn('payment_type', ['gold', 'silver'])->map(fn ($a) => [
                                        'metal' => ucfirst((string) $a->payment_type),
                                        'sub_type' => $a->metal_sub_type ?? '',
                                        'fine_wt' => number_format((float) $a->metal_wt, 3),
                                        'amount' => number_format((float) $a->amount, 2),
                                    ])->values(),
                                    'karigar_name' => $item->karigar?->name ?? 'Not Assigned',
                                    'karigar_job_no' => $item->karigar_job_no ?? 'â€”',
                                    'issued_gold_wt' => number_format((float) $item->issued_gold_wt, 3),
                                    'received_wt' => number_format((float) $item->received_wt, 3),
                                    'wastage_wt' => number_format((float) $item->wastage_wt, 3),
                                    'making_charges' => number_format((float) $item->making_charges, 2),
                                    'purchase_bill_id' => $item->purchase_bill_id ?? 'â€”',
                                    'sell_bill_id' => $item->sell_bill_id ?? 'â€”',
                                    'status' => ucwords(str_replace('_', ' ', $item->status)),
                                    'notes' => $order->notes ?? '',
                                    'attachments' => $itemAttachments,
                                ];

                                $displayWt = (float) $item->received_wt > 0 ? $item->received_wt : $item->expected_wt;
                                $canDelete = $order->karigarJobs->isEmpty() && (int) $item->purchased_qty === 0 && (int) $item->sold_qty === 0;
                            @endphp
                            <tr class="order-item-row {{ $order->is_urgent ? 'ju-urgent-row' : '' }}" data-stages="{{ implode(',', $stages) }}">
                                <td class="text-nowrap">
                                    <div class="fw-bold text-dark">{{ $order->order_no }}</div>
                                    @if ($order->is_urgent)
                                        <span class="ju-urgent-pill"><i class="bi bi-lightning-fill me-1"></i>URGENT</span>
                                    @else
                                        <div class="small text-muted">{{ $order->order_date?->format('d M Y') }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="erp-mini-avatar"><i class="bi bi-person"></i></span>
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $order->customer->name }}</div>
                                            <div class="small text-muted">{{ $order->customer->phone }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($item->photo_path)
                                            <img src="{{ asset('storage/' . $item->photo_path) }}"
                                                 alt="{{ $item->item_name }}"
                                                 class="erp-item-thumb ju-table-thumb-zoom"
                                                 style="cursor: zoom-in;"
                                                 title="Click to preview">
                                        @else
                                            <span class="erp-item-thumb-placeholder">
                                                <i class="bi bi-award"></i>
                                            </span>
                                        @endif
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $item->item_name }}</div>
                                            <div class="small text-muted">
                                                {{ $item->metal }} &middot; {{ $item->carat && $item->carat !== 'â€”' ? $item->carat : ($item->purity_pct . '%') }}
                                                @if ($item->category)
                                                    &middot; {{ $item->category }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($item->karigar)
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="erp-mini-avatar"><i class="bi bi-person-badge"></i></span>
                                            <div>
                                                <div class="fw-medium text-dark">{{ $item->karigar->name }}</div>
                                                <div class="small text-muted">{{ $item->karigar_job_no }}</div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="fw-medium text-dark text-nowrap">
                                    {{ $item->qty }} Pcs / {{ number_format((float) $displayWt, 3) }} g
                                </td>
                                <td class="text-nowrap">
                                    <span class="small text-dark">
                                        <i class="bi bi-calendar3 text-muted me-1"></i>{{ $order->order_date?->format('d M Y') }}
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    @if ($order->due_date)
                                        <span class="small text-dark">
                                            <i class="bi bi-calendar-check text-muted me-1"></i>{{ $order->due_date->format('d M Y') }}
                                        </span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="fw-semibold text-dark text-nowrap">
                                    &#8377;{{ number_format((float) ($item->estimated_amount > 0 ? $item->estimated_amount : $order->total_amount), 0) }}
                                </td>
                                <td class="text-nowrap">
                                    <x-status-pill :status="$item->status" />
                                </td>
                                <td class="text-end no-print">
                                    <div class="dropdown ju-row-action-dropdown">
                                        <button class="erp-three-dot-btn"
                                                type="button"
                                                aria-expanded="false"
                                                title="Actions">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end erp-action-dropdown shadow border-0">
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item btn-order-details"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#orderDetailsModal"
                                                        data-details='@json($detailPayload)'>
                                                    <i class="bi bi-eye me-2 text-muted"></i>View Details
                                                </button>
                                            </li>

                                            @if (in_array($item->status, ['new', 'draft'], true))
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item btn-edit-order"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#orderFormModal"
                                                            data-order='@json($editPayload)'>
                                                        <i class="bi bi-pencil me-2 text-muted"></i>Edit Order
                                                    </button>
                                                </li>
                                                @if ($item->remainingAssignableQty() > 0)
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item btn-assign-karigar"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#assignKarigarModal"
                                                                data-action="{{ route('orders.assign-karigar', $item) }}"
                                                                data-order-no="{{ $order->order_no }}"
                                                                data-is-urgent="{{ $order->is_urgent ? '1' : '0' }}"
                                                                data-customer-name="{{ $order->customer->name }}"
                                                                data-item-name="{{ $item->item_name }}"
                                                                data-metal="{{ $item->metal }}"
                                                                data-purity="{{ $item->carat && $item->carat !== 'â€”' ? $item->carat : ($item->purity_pct . '%') }}"
                                                                data-remaining-qty="{{ $item->remainingAssignableQty() }}"
                                                                data-expected-wt="{{ $item->expected_wt }}">
                                                            <i class="bi bi-hammer me-2 text-warning"></i>Assign Karigar
                                                        </button>
                                                    </li>
                                                @endif
                                            @endif

                                            @if ($item->status === 'karigar_work')
                                                @if ($item->karigarJobs->isNotEmpty())
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item btn-view-karigar-jobs"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#karigarJobModal"
                                                                data-order-no="{{ $order->order_no }}"
                                                                data-item-name="{{ $item->item_name }}"
                                                                data-jobs='@json($jobsPayload)'>
                                                            <i class="bi bi-tools me-2 text-primary"></i>View Karigar Job
                                                        </button>
                                                    </li>
                                                @endif
                                                @if ($item->karigarJobs->contains(fn ($j) => $j->remainingQty() > 0))
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item btn-receive-work"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#receiveWorkModal"
                                                                data-action="{{ route('orders.receive-work', $item) }}"
                                                                data-order-no="{{ $order->order_no }}"
                                                                data-item-name="{{ $item->item_name }}"
                                                                data-jobs='@json($jobsPayload)'>
                                                            <i class="bi bi-box-arrow-in-down me-2 text-primary"></i>Receive Work
                                                        </button>
                                                    </li>
                                                @endif
                                            @endif

                                            @if ($item->remainingPurchaseQty() > 0)
                                                <li>
                                                    <a href="{{ route('orders.purchase', $item) }}" class="dropdown-item">
                                                        <i class="bi bi-cart me-2 text-warning"></i>Purchase
                                                    </a>
                                                </li>
                                            @endif

                                            @if ($item->availableForSaleQty() > 0)
                                                <li>
                                                    <a href="{{ route('orders.sell', $item) }}" class="dropdown-item">
                                                        <i class="bi bi-tag me-2 text-primary"></i>Sell
                                                    </a>
                                                </li>
                                            @endif

                                            @if ($item->remainingDeliveryQty() > 0)
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item btn-confirm-delivery"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#confirmDeliveryModal"
                                                            data-action="{{ route('orders.confirm-delivery', $item) }}"
                                                            data-order-no="{{ $order->order_no }}"
                                                            data-customer="{{ $order->customer->name }} ({{ $order->customer->phone }})"
                                                            data-item-name="{{ $item->item_name }}"
                                                            data-sold-qty="{{ $item->sold_qty }}"
                                                            data-delivered-qty="{{ $item->delivered_qty }}"
                                                            data-remaining-qty="{{ $item->remainingDeliveryQty() }}">
                                                        <i class="bi bi-check2-circle me-2 text-success"></i>Confirm Delivery
                                                    </button>
                                                </li>
                                            @endif

                                            <li>
                                                <a href="{{ route('orders.print', $order) }}" target="_blank" class="dropdown-item">
                                                    <i class="bi bi-printer me-2 text-muted"></i>Print Order
                                                </a>
                                            </li>

                                            @if (in_array($item->status, ['new', 'draft'], true) && $canDelete)
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <form method="POST"
                                                          action="{{ route('orders.destroy', $order) }}"
                                                          class="ju-delete-order-form"
                                                          data-order-no="{{ $order->order_no }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="bi bi-trash me-2"></i>Delete Order
                                                        </button>
                                                    </form>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach

                    @php
                        $hasActiveFilters = trim((string) request('q', '')) !== ''
                            || trim((string) request('order_date', '')) !== ''
                            || trim((string) request('delivery_date', '')) !== ''
                            || trim((string) request('karigar_id', '')) !== ''
                            || trim((string) request('status', '')) !== ''
                            || (string) request('tab', 'all') !== 'all';
                    @endphp
                    <tr id="ordersEmptyRow" style="{{ $hasRows ? 'display: none;' : '' }}">
                        <td colspan="10" class="text-center py-5">
                            <div class="erp-empty-icon mx-auto mb-3">
                                <i class="bi {{ $hasActiveFilters ? 'bi-funnel' : 'bi-bag-plus' }}"></i>
                            </div>
                            @if ($hasActiveFilters)
                                <h5 class="fw-semibold mb-1">No orders match your filters</h5>
                                <p class="text-muted small mb-3">Try clearing or adjusting your search, date, karigar, or status filters.</p>
                                <button type="button" id="juEmptyClearFiltersBtn" class="btn btn-outline-warning px-4 no-print">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Clear Filters
                                </button>
                            @else
                                <h5 class="fw-semibold mb-1">No orders found</h5>
                                <p class="text-muted small mb-3">Create your first customer jewellery order to start tracking karigar work, purchase, and delivery.</p>
                                <button type="button"
                                        class="btn btn-erp-primary px-4 no-print ju-open-new-order-empty"
                                        data-bs-toggle="modal"
                                        data-bs-target="#orderFormModal">
                                    <i class="bi bi-plus-lg me-1"></i> New Order
                                </button>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="p-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 no-print">
            <div class="small text-muted">
                Showing {{ $orders->firstItem() ?? 0 }}&ndash;{{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} orders
            </div>
            <div class="d-flex align-items-center gap-3">
                @if ($orders->hasPages())
                    {{ $orders->links('pagination::bootstrap-5') }}
                @endif
                <form method="GET" action="{{ route('orders.index') }}" class="d-flex align-items-center gap-2">
                    @foreach (request()->except(['per_page', 'page']) as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <label class="small text-muted text-nowrap">Rows per page:</label>
                    <select name="per_page" class="form-select form-select-sm ju-per-page-select" style="width: 72px;">
                        @foreach ([5, 10, 15, 25, 50] as $sz)
                            <option value="{{ $sz }}" {{ (int) $perPage === $sz ? 'selected' : '' }}>{{ $sz }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    </div>
