{{-- Order Summary Popup (95vw, 90vh, fixed header, scrollable body) --}}
<div class="modal fade" id="orderSummaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable ju-xl-popup-dialog">
        <div class="modal-content ju-xl-popup">
            <div class="ju-xl-header">
                <div>
                    <h5 class="fw-bold mb-0" style="color: #1F1F29;">Order Summary</h5>
                    <div class="small text-muted">Overview of all orders by stage, karigar and metal</div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <div class="ju-popup-switcher d-none d-md-inline-flex">
                        <button type="button" class="ju-switch-pill active">
                            <i class="bi bi-bar-chart-line me-1"></i>Order summary
                        </button>
                        <button type="button"
                                class="ju-switch-pill"
                                data-bs-dismiss="modal"
                                data-bs-toggle="modal"
                                data-bs-target="#deletedOrdersModal">
                            <i class="bi bi-trash text-danger me-1"></i>Deleted <span id="sumHeaderDelCount">{{ $deletedCount }}</span>
                        </button>
                    </div>

                    <button type="button" class="ju-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            <div class="modal-body ju-xl-body">
                {{-- Filters --}}
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <div class="input-group input-group-sm" style="max-width: 260px;">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-warning"></i></span>
                        <input type="text" id="sumSearchInput" class="form-control border-start-0" placeholder="Customer, mobile or order ID">
                    </div>

                    <select id="sumDateRange" class="form-select form-select-sm" style="max-width: 140px;">
                        <option value="all">All time</option>
                        <option value="today">Today</option>
                        <option value="7days">Last 7 days</option>
                        <option value="month">This month</option>
                    </select>

                    <select id="sumMetalFilter" class="form-select form-select-sm" style="max-width: 130px;">
                        <option value="">All metal</option>
                        <option value="Gold">Gold</option>
                        <option value="Silver">Silver</option>
                    </select>

                    <select id="sumPaymentFilter" class="form-select form-select-sm" style="max-width: 140px;">
                        <option value="">All payment</option>
                        <option value="cash">Cash</option>
                        <option value="online">Online</option>
                        <option value="gold">Gold</option>
                        <option value="silver">Silver</option>
                    </select>

                    <button type="button" id="sumUrgentBtn" class="btn btn-sm ju-urgent-filter-btn">
                        <i class="bi bi-lightning-fill me-1"></i>Urgent only
                    </button>
                </div>

                {{-- 5 Top Summary Cards --}}
                <div class="row row-cols-2 row-cols-md-5 g-2 mb-3">
                    <div class="col">
                        <div class="ju-sum-kpi ju-kpi-peach">
                            <div class="ju-kpi-lbl">Total Orders</div>
                            <div class="ju-kpi-val text-warning" id="sumKpiTotalOrders">0</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ju-sum-kpi">
                            <div class="ju-kpi-lbl">Active / Delivered</div>
                            <div class="ju-kpi-val text-dark" id="sumKpiActiveDelivered">0 / 0</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ju-sum-kpi">
                            <div class="ju-kpi-lbl">Total Value</div>
                            <div class="ju-kpi-val text-dark" id="sumKpiTotalValue">&#8377;0</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ju-sum-kpi ju-kpi-green">
                            <div class="ju-kpi-lbl">Received Amount</div>
                            <div class="ju-kpi-val text-success" id="sumKpiReceived">&#8377;0</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ju-sum-kpi ju-kpi-red">
                            <div class="ju-kpi-lbl">Pending Due</div>
                            <div class="ju-kpi-val text-danger" id="sumKpiPendingDue">&#8377;0</div>
                        </div>
                    </div>
                </div>

                {{-- Live Status Section --}}
                <div class="ju-panel-card mb-3">
                    <div class="ju-panel-head">
                        <span class="ju-mini-ic"><i class="bi bi-lightning-charge"></i></span>
                        <span class="fw-bold small" style="color: #D95B00;">Live status (active orders)</span>
                    </div>
                    <div class="row row-cols-2 row-cols-md-5 g-2 p-2">
                        <div class="col">
                            <div class="ju-live-box">
                                <span class="ju-mini-ic"><i class="bi bi-box"></i></span>
                                <div>
                                    <div class="fw-bold" id="sumLiveActive">0</div>
                                    <div class="text-muted" style="font-size:0.72rem;">Active orders</div>
                                </div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="ju-live-box">
                                <span class="ju-mini-ic"><i class="bi bi-lightning"></i></span>
                                <div>
                                    <div class="fw-bold" id="sumLiveUrgent">0</div>
                                    <div class="text-muted" style="font-size:0.72rem;">Urgent orders</div>
                                </div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="ju-live-box">
                                <span class="ju-mini-ic"><i class="bi bi-clock"></i></span>
                                <div>
                                    <div class="fw-bold" id="sumLiveDue3">0</div>
                                    <div class="text-muted" style="font-size:0.72rem;">Due in 3 days</div>
                                </div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="ju-live-box">
                                <span class="ju-mini-ic"><i class="bi bi-coin"></i></span>
                                <div>
                                    <div class="fw-bold" id="sumLiveGold">0.000 g</div>
                                    <div class="text-muted" style="font-size:0.72rem;">Gold with karigars</div>
                                </div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="ju-live-box">
                                <span class="ju-mini-ic"><i class="bi bi-award"></i></span>
                                <div>
                                    <div class="fw-bold" id="sumLiveSilver">0.000 g</div>
                                    <div class="text-muted" style="font-size:0.72rem;">Silver with karigars</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Stage-Wise Summary --}}
                <div class="ju-panel-card mb-3">
                    <div class="ju-panel-head">
                        <span class="ju-mini-ic"><i class="bi bi-clipboard-data"></i></span>
                        <span class="fw-bold small" style="color: #D95B00;">Stage-wise summary</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 ju-summary-table">
                            <thead>
                                <tr>
                                    <th>Stage</th>
                                    <th>Orders</th>
                                    <th>Items</th>
                                    <th>Gross</th>
                                    <th>Fine</th>
                                    <th>Total</th>
                                    <th>Advance / Paid</th>
                                    <th>Balance</th>
                                </tr>
                            </thead>
                            <tbody id="sumStageTableBody"></tbody>
                        </table>
                    </div>
                </div>

                {{-- Karigar-Wise & Metal-Wise --}}
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="ju-panel-card h-100">
                            <div class="ju-panel-head">
                                <span class="ju-mini-ic"><i class="bi bi-wrench"></i></span>
                                <span class="fw-bold small" style="color: #D95B00;">Karigar-wise</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0 ju-summary-table">
                                    <thead>
                                        <tr>
                                            <th>Karigar</th>
                                            <th>Pending Items</th>
                                            <th>Received</th>
                                            <th>Fine Pending</th>
                                        </tr>
                                    </thead>
                                    <tbody id="sumKarigarTableBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="ju-panel-card h-100">
                            <div class="ju-panel-head">
                                <span class="ju-mini-ic"><i class="bi bi-gem"></i></span>
                                <span class="fw-bold small" style="color: #D95B00;">Metal-wise</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0 ju-summary-table">
                                    <thead>
                                        <tr>
                                            <th>Metal</th>
                                            <th>Orders</th>
                                            <th>Fine</th>
                                            <th>Total</th>
                                            <th>Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody id="sumMetalTableBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Deleted Orders Popup (95vw, 90vh, fixed header, scrollable body) --}}
<div class="modal fade" id="deletedOrdersModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable ju-xl-popup-dialog">
        <div class="modal-content ju-xl-popup">
            <div class="ju-xl-header">
                <div>
                    <h5 class="fw-bold mb-0" style="color: #1F1F29;">Deleted Orders</h5>
                    <div class="small text-muted">Deleted orders, you can restore them here</div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <div class="ju-popup-switcher d-none d-md-inline-flex">
                        <button type="button"
                                class="ju-switch-pill"
                                data-bs-dismiss="modal"
                                data-bs-toggle="modal"
                                data-bs-target="#orderSummaryModal">
                            <i class="bi bi-bar-chart-line me-1"></i>Order summary
                        </button>
                        <button type="button" class="ju-switch-pill active">
                            <i class="bi bi-trash me-1"></i>Deleted <span id="delHeaderCount">{{ $deletedCount }}</span>
                        </button>
                    </div>

                    <button type="button" class="ju-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            <div class="modal-body ju-xl-body">
                {{-- Filters --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="input-group input-group-sm" style="max-width: 240px;">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-warning"></i></span>
                            <input type="text" id="delSearchInput" class="form-control border-start-0" placeholder="Customer, mobile or order ID">
                        </div>

                        <select id="delDateRange" class="form-select form-select-sm" style="max-width: 130px;">
                            <option value="all">All time</option>
                            <option value="today">Today</option>
                            <option value="7days">Last 7 days</option>
                            <option value="month">This month</option>
                        </select>

                        <select id="delMetalFilter" class="form-select form-select-sm" style="max-width: 120px;">
                            <option value="">All metal</option>
                            <option value="Gold">Gold</option>
                            <option value="Silver">Silver</option>
                        </select>

                        <select id="delPaymentFilter" class="form-select form-select-sm" style="max-width: 130px;">
                            <option value="">All payment</option>
                            <option value="cash">Cash</option>
                            <option value="online">Online</option>
                            <option value="gold">Gold</option>
                            <option value="silver">Silver</option>
                        </select>

                        <button type="button" id="delUrgentBtn" class="btn btn-sm ju-urgent-filter-btn">
                            <i class="bi bi-lightning-fill me-1"></i>Urgent only
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-2 small">
                        <span>Show</span>
                        <select id="delPerPage" class="form-select form-select-sm" style="width: 72px;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        <span>entries</span>
                    </div>
                </div>

                {{-- 5 Summary Cards --}}
                <div class="row row-cols-2 row-cols-md-5 g-2 mb-3">
                    <div class="col">
                        <div class="ju-sum-kpi ju-kpi-peach">
                            <div class="ju-kpi-lbl">Deleted Orders</div>
                            <div class="ju-kpi-val text-warning" id="delKpiCount">0</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ju-sum-kpi">
                            <div class="ju-kpi-lbl">Total Value</div>
                            <div class="ju-kpi-val text-dark" id="delKpiTotalValue">&#8377;0</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ju-sum-kpi ju-kpi-green">
                            <div class="ju-kpi-lbl">Advance Received</div>
                            <div class="ju-kpi-val text-success" id="delKpiAdvance">&#8377;0</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ju-sum-kpi">
                            <div class="ju-kpi-lbl">Fine Weight</div>
                            <div class="ju-kpi-val text-dark" style="font-size:0.95rem;" id="delKpiFineWt">G 0.000 &bull; S 0.000</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ju-sum-kpi ju-kpi-red">
                            <div class="ju-kpi-lbl">Urgent Orders</div>
                            <div class="ju-kpi-val text-danger" id="delKpiUrgent">0</div>
                        </div>
                    </div>
                </div>

                {{-- Deleted Orders Table --}}
                <div class="ju-panel-card">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 ju-summary-table">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Order ID</th>
                                    <th>Deleted On</th>
                                    <th>Customer</th>
                                    <th>Product</th>
                                    <th>Was In</th>
                                    <th>Fine Wt</th>
                                    <th>Total</th>
                                    <th>Advance</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="deletedOrdersTableBody">
                                <tr><td colspan="11" class="text-center py-4 text-muted">No orders found</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted" id="delPaginationInfo">Showing 0 of 0 entries</div>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" id="delPrevBtn" class="btn btn-sm btn-light border">&lsaquo; Prev</button>
                    <span class="btn btn-sm btn-erp-primary disabled" id="delCurrentPageBadge">1</span>
                    <button type="button" id="delNextBtn" class="btn btn-sm btn-light border">Next &rsaquo;</button>
                </div>
            </div>
        </div>
    </div>
</div>
