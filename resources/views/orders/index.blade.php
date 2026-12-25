@extends('layouts.app')

@section('title', 'Order Management')

@section('content')
    {{-- Page Title & Action Buttons --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <div class="erp-page-icon">
                <i class="bi bi-clipboard-check"></i>
            </div>
            <div>
                <h1 class="h4 fw-bold mb-0" style="color: var(--erp-text);">Order Management</h1>
                <div class="text-muted" style="font-size: 0.78rem;">Manage customer orders, karigar work, purchase and delivery</div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 no-print">
            <button type="button"
                    id="juOpenNewOrderBtn"
                    class="btn btn-erp-primary px-3"
                    data-bs-toggle="modal"
                    data-bs-target="#orderFormModal">
                <i class="bi bi-plus-lg me-1"></i> New Order
            </button>

            <button type="button"
                    class="btn btn-erp-pdf px-3"
                    data-bs-toggle="modal"
                    data-bs-target="#pdfSelectModal">
                <i class="bi bi-file-earmark-pdf me-1"></i> PDF
            </button>

            <button type="button"
                    class="btn btn-erp-excel px-3"
                    data-bs-toggle="modal"
                    data-bs-target="#excelSelectModal">
                <i class="bi bi-file-earmark-excel me-1"></i> Excel
            </button>

            <div class="dropdown">
                <button class="btn btn-erp-more" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="All Orders Details">
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end ju-global-menu shadow border-0 p-2">
                    <div class="ju-global-menu-title">
                        <span class="ju-mini-ic"><i class="bi bi-clipboard-data"></i></span>
                        <span>ALL ORDERS DETAILS</span>
                    </div>
                    <button type="button"
                            class="ju-global-menu-item"
                            data-bs-toggle="modal"
                            data-bs-target="#orderSummaryModal">
                        <span class="ju-gm-icon ju-gm-orange"><i class="bi bi-bar-chart-line"></i></span>
                        <span class="flex-grow-1 text-start">
                            <span class="d-block fw-bold text-dark">Order Summary</span>
                            <span class="d-block text-muted" style="font-size: 0.74rem;">Overview of all orders</span>
                        </span>
                        <span class="ju-gm-count ju-gm-count-orange" id="globalSummaryCount">{{ $counts['all'] }}</span>
                    </button>
                    <button type="button"
                            class="ju-global-menu-item"
                            data-bs-toggle="modal"
                            data-bs-target="#deletedOrdersModal">
                        <span class="ju-gm-icon ju-gm-red"><i class="bi bi-trash"></i></span>
                        <span class="flex-grow-1 text-start">
                            <span class="d-block fw-bold text-dark">Deleted Orders</span>
                            <span class="d-block text-muted" style="font-size: 0.74rem;">Removed orders, restore here</span>
                        </span>
                        <span class="ju-gm-count ju-gm-count-red" id="globalDeletedCount">{{ $deletedCount }}</span>
                    </button>
                    <a href="{{ route('orders.settings.index') }}"
                       class="ju-global-menu-item text-decoration-none">
                        <span class="ju-gm-icon ju-gm-orange"><i class="bi bi-gear"></i></span>
                        <span class="flex-grow-1 text-start">
                            <span class="d-block fw-bold text-dark">Order Setting</span>
                            <span class="d-block text-muted" style="font-size: 0.74rem;">Bill format, logo, numbering &amp; terms</span>
                        </span>
                        <i class="bi bi-chevron-right text-muted small"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Flash & Validation Alerts --}}
    <x-alert-messages />

    @if (! $purchaseRouteName || ! $sellRouteName)
        <div class="alert alert-light border shadow-sm mb-3 small d-flex align-items-center gap-2 rounded-3 no-print" role="alert">
            <i class="bi bi-info-circle-fill text-warning fs-5"></i>
            <div>
                <strong>Billing Integration Blocker:</strong>
                @if (! $purchaseRouteName)
                    Existing <strong>Purchase Billing</strong> route/controller not found in this project.
                @endif
                @if (! $sellRouteName)
                    Existing <strong>Sell Billing</strong> route/controller not found in this project.
                @endif
                Clicking Purchase or Sell will not alter order status until those modules are present.
            </div>
        </div>
    @endif

    {{-- 5 Summary Cards in a Single Responsive Row --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
        <div class="col" data-summary-key="all" onclick="document.querySelector('.erp-tab-pill[data-erp-tab=\'all\']')?.click()" style="cursor:pointer;">
            <x-order-summary-card title="All Orders" :count="$counts['all']" variant="orange" icon="bi-cart3" />
        </div>
        <div class="col" data-summary-key="karigar_work" onclick="document.querySelector('.erp-tab-pill[data-erp-tab=\'karigar_work\']')?.click()" style="cursor:pointer;">
            <x-order-summary-card title="Karigar Work" :count="$counts['karigar_work']" variant="purple" icon="bi-hammer" />
        </div>
        <div class="col" data-summary-key="purchase_pending" onclick="document.querySelector('.erp-tab-pill[data-erp-tab=\'purchase_pending\']')?.click()" style="cursor:pointer;">
            <x-order-summary-card title="Purchase Pending" :count="$counts['purchase_pending']" variant="yellow" icon="bi-cart" />
        </div>
        <div class="col" data-summary-key="ready_for_sale" onclick="document.querySelector('.erp-tab-pill[data-erp-tab=\'ready_for_sale\']')?.click()" style="cursor:pointer;">
            <x-order-summary-card title="Ready for Sale" :count="$counts['ready_for_sale']" variant="blue" icon="bi-tag" />
        </div>
        <div class="col" data-summary-key="delivery_completed" onclick="document.querySelector('.erp-tab-pill[data-erp-tab=\'delivery_completed\']')?.click()" style="cursor:pointer;">
            <x-order-summary-card title="Delivered Orders" :count="$counts['delivery_completed']" variant="green" icon="bi-check-circle" />
        </div>
    </div>

    {{-- 5 Horizontal Status Tabs --}}
    <div class="erp-tabs-bar mb-3 no-print">
        @php
            $tabs = [
                'all' => ['label' => 'All Orders', 'count' => $counts['all'], 'icon' => 'bi-grid'],
                'karigar_work' => ['label' => 'Karigar Work', 'count' => $counts['karigar_work'], 'icon' => 'bi-hammer'],
                'purchase_pending' => ['label' => 'Purchase Pending', 'count' => $counts['purchase_pending'], 'icon' => 'bi-cart'],
                'ready_for_sale' => ['label' => 'Ready for Sale', 'count' => $counts['ready_for_sale'], 'icon' => 'bi-tag'],
                'delivery_completed' => ['label' => 'Delivered Orders', 'count' => $counts['delivery_completed'], 'icon' => 'bi-check-circle'],
            ];
        @endphp

        @foreach ($tabs as $key => $tab)
            <button type="button"
                    class="erp-tab-pill {{ $activeTab === $key ? 'active' : '' }}"
                    data-erp-tab="{{ $key }}">
                <i class="bi {{ $tab['icon'] }}"></i>
                <span>{{ $tab['label'] }} ({{ $tab['count'] }})</span>
            </button>
        @endforeach
    </div>

    {{-- Search & Filters Toolbar (Single Row on Desktop) --}}
    <form id="ordersFilterForm" method="GET" action="{{ route('orders.index') }}" class="erp-filter-card mb-3 no-print">
        <input type="hidden" name="tab" id="ordersActiveTabInput" value="{{ $activeTab }}">
        <div class="erp-filter-row">
            <div class="erp-filter-search">
                <label class="form-label erp-filter-label">Search</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input id="orderSearchInput"
                           type="text"
                           name="q"
                           value="{{ $filters['q'] }}"
                           class="form-control border-start-0"
                           placeholder="Type here to search">
                </div>
            </div>

            <div class="erp-filter-date">
                <label class="form-label erp-filter-label">Order Date</label>
                <input type="date" name="order_date" value="{{ $filters['order_date'] }}" class="form-control form-control-sm">
            </div>

            <div class="erp-filter-date">
                <label class="form-label erp-filter-label">Delivery Date</label>
                <input type="date" name="delivery_date" value="{{ $filters['delivery_date'] }}" class="form-control form-control-sm">
            </div>

            <div class="erp-filter-select">
                <label class="form-label erp-filter-label">Karigar</label>
                <select name="karigar_id" class="form-select form-select-sm">
                    <option value="">All Karigar</option>
                    @foreach ($karigars as $karigar)
                        <option value="{{ $karigar->id }}" {{ (string) $filters['karigar_id'] === (string) $karigar->id ? 'selected' : '' }}>
                            {{ $karigar->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="erp-filter-status">
                <label class="form-label erp-filter-label"><i class="bi bi-funnel me-1"></i>Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="draft" {{ $filters['status'] === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="new" {{ $filters['status'] === 'new' ? 'selected' : '' }}>New</option>
                    <option value="karigar_work" {{ $filters['status'] === 'karigar_work' ? 'selected' : '' }}>Karigar Work</option>
                    <option value="purchase_pending" {{ $filters['status'] === 'purchase_pending' ? 'selected' : '' }}>Purchase Pending</option>
                    <option value="ready_for_sale" {{ $filters['status'] === 'ready_for_sale' ? 'selected' : '' }}>Ready for Sale</option>
                    <option value="delivery_completed" {{ $filters['status'] === 'delivery_completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>

            <div class="erp-filter-actions">
                <button type="submit" class="btn btn-sm btn-erp-primary px-3 text-nowrap">
                    <i class="bi bi-funnel me-1"></i>Apply
                </button>
                <a id="ordersFilterResetBtn" href="{{ route('orders.index') }}" class="btn btn-sm btn-light border px-3 text-nowrap">
                    <i class="bi bi-arrow-clockwise me-1"></i>Reset
                </a>
            </div>
        </div>
    </form>

    {{-- Premium Order Table --}}
    <div id="ordersTableContainer">
        @include('orders.partials.orders-table')
    </div>

    @include('orders.partials.order-form-modal')
    @include('orders.partials.summary-and-deleted-modals')

    {{-- Full-screen Image Preview Modal --}}
    <div class="modal fade" id="juImageLightboxModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-dark border-0 rounded-4 overflow-hidden">
                <div class="modal-header border-0 py-2 px-3">
                    <span class="text-white small fw-semibold">Design Image Preview</span>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-2">
                    <img id="juLightboxImg" src="" alt="Design Preview" class="img-fluid rounded" style="max-height: 80vh; cursor: zoom-in;">
                </div>
            </div>
        </div>
    </div>

    {{-- Order Details Modal --}}
    <div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom bg-white">
                    <h5 class="modal-title fw-bold">Order Details &mdash; <span id="detailOrderNo"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 small" id="orderDetailsBody"></div>
                </div>
                <div class="modal-footer border-top bg-white">
                    <a id="detailPrintBtn" href="#" target="_blank" rel="noopener" class="btn btn-outline-warning">
                        <i class="bi bi-printer me-1"></i>Print Receipt
                    </a>
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @include('orders.partials.assign-karigar-and-export-modals')

    {{-- View Karigar Job & Issue Material Modal --}}
    <div class="modal fade" id="karigarJobModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Karigar Jobs &mdash; <span id="kjOrderNo"></span> (<span id="kjItemName"></span>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="karigarJobModalBody"></div>
                <div class="modal-footer border-top">
                    <a id="detailPrintBtn" href="#" target="_blank" class="btn btn-outline-warning">
                        <i class="bi bi-printer me-1"></i>Print Receipt
                    </a>
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Receive Work Modal --}}
    <div class="modal fade" id="receiveWorkModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form id="receiveWorkForm" method="POST" action="" class="modal-content rounded-4 border-0 shadow">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Receive Finished Jewellery</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Order: <strong id="receiveOrderNo"></strong> &middot; Item: <strong id="receiveItemName"></strong>
                    </p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Karigar Job *</label>
                            <select name="karigar_job_id" id="receiveJobSelect" class="form-select" required></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Receive Qty *</label>
                            <input type="number" min="1" name="received_qty" id="receiveQtyInput" class="form-control" value="1" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Receipt Date *</label>
                            <input type="date" name="receipt_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Gross Wt (g) *</label>
                            <input type="number" step="0.001" min="0.001" name="gross_wt" id="rwGrossWt" class="form-control rw-calc" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Stone Wt (g) *</label>
                            <input type="number" step="0.001" min="0" name="stone_wt" id="rwStoneWt" class="form-control rw-calc" value="0" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Tunch (%) *</label>
                            <input type="number" step="0.001" min="0.001" max="100" name="tunch" id="rwTunch" class="form-control rw-calc" value="91.600" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Wastage (%) *</label>
                            <input type="number" step="0.001" min="0" max="100" name="wastage_pct" id="rwWastagePct" class="form-control rw-calc" value="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">CD Purity (%) *</label>
                            <input type="number" step="0.001" min="0.001" max="100" name="cd_purity" id="rwCdPurity" class="form-control rw-calc" value="91.600" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Labour Amount (&#8377;) *</label>
                            <input type="number" step="0.01" min="0" name="labour_amount" class="form-control" value="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Calculated Preview</label>
                            <div class="form-control bg-light small" id="rwCalcPreview">Net: 0g | Fine: 0g | CD: 0g</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <input type="text" name="remarks" class="form-control" placeholder="Optional">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-erp-primary">Save Work Receipt</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Confirm Delivery Modal --}}
    <div class="modal fade" id="confirmDeliveryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="confirmDeliveryForm" method="POST" action="" class="modal-content rounded-4 border-0 shadow">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Confirm Customer Delivery</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="p-2 rounded bg-light border small mb-3">
                        <div>Order: <strong id="deliveryOrderNo"></strong></div>
                        <div>Customer: <strong id="deliveryCustomer"></strong></div>
                        <div>Item: <strong id="deliveryItemName"></strong></div>
                        <div>Sold: <strong id="deliverySoldQty"></strong> | Delivered: <strong id="deliveryDoneQty"></strong> | Pending: <strong id="deliveryPendingQty"></strong></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Deliver Quantity *</label>
                        <input id="deliveryQtyInput" type="number" min="1" name="deliver_qty" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Delivery Date *</label>
                        <input type="date" name="delivery_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Remarks</label>
                        <textarea name="remarks" rows="2" class="form-control" placeholder="Handed over to customer..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Confirm Delivery</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    window.JU_ORDER_CONFIG = {
        storeUrl: @json(route('orders.store')),
        dashboardDataUrl: @json(route('orders.dashboard-data')),
        customerSearchUrl: @json(route('orders.customers.search')),
        karigarSearchUrl: @json(route('orders.karigars.search')),
        exportPdfUrl: @json(route('orders.export.pdf')),
        exportExcelUrl: @json(route('orders.export.excel')),
        summaryDataUrl: @json(route('orders.summary-data')),
        deletedDataUrl: @json(route('orders.deleted-data')),
        nextOrderNo: @json($nextOrderNum),
        metalMasters: @json($metalMasters),
        customerBalances: @json($customerBalances),
        bankAccounts: @json($bankAccounts->pluck('bank_name')),
        maxUploadBytes: {{ (int) (filter_var(ini_get('upload_max_filesize'), FILTER_SANITIZE_NUMBER_INT) ?: 2) * 1024 * 1024 }},
        hasErrors: @json($errors->any())
    };
</script>
@endpush
