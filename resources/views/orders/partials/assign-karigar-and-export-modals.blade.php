{{-- Redesigned Assign Karigar Job Modal --}}
<div class="modal fade" id="assignKarigarModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <form id="assignKarigarForm" method="POST" action="" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom bg-white rounded-top-4 py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" style="color:#1F1F29;">Assign Karigar Job</h5>
                    <div class="small text-muted">Assign order item to a karigar and issue metal</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                {{-- Compact Order Information Strip --}}
                <div class="ju-ak-summary-strip mb-3">
                    <div class="row g-2 small">
                        <div class="col-6 col-md-3">
                            <div class="text-muted" style="font-size:0.72rem;">Order ID</div>
                            <div class="fw-bold text-dark">
                                <span id="assignOrderNo">—</span>
                                <span id="assignUrgentBadge" class="badge bg-danger ms-1 d-none" style="font-size:0.62rem;">URGENT</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted" style="font-size:0.72rem;">Customer</div>
                            <div class="fw-semibold text-dark text-truncate" id="assignCustomerName">—</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted" style="font-size:0.72rem;">Product</div>
                            <div class="fw-semibold text-dark text-truncate" id="assignItemName">—</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted" style="font-size:0.72rem;">Metal / Purity</div>
                            <div class="fw-semibold text-dark"><span id="assignMetal">—</span> &middot; <span id="assignPurity">—</span></div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted" style="font-size:0.72rem;">Pending Qty</div>
                            <div class="fw-bold text-warning" id="assignPendingQty">0</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted" style="font-size:0.72rem;">Order Weight</div>
                            <div class="fw-semibold text-dark" id="assignOrderWt">0.000 g</div>
                        </div>
                    </div>
                </div>

                {{-- Karigar Details (Searchable Dropdown + Add New) --}}
                <div class="mb-3">
                    <div class="fw-semibold small text-uppercase text-muted mb-2" style="letter-spacing:0.04em;">Karigar Details</div>
                    <div class="row g-3">
                        <div class="col-md-7 position-relative">
                            <label class="form-label small fw-semibold">Search or Add Karigar *</label>
                            <input type="hidden" name="karigar_id" id="assignKarigarId" value="">
                            <input type="hidden" name="new_karigar_name" id="assignNewKarigarName" value="">
                            <input type="text"
                                   id="juKarigarSearchInput"
                                   class="form-control ju-rounded-input"
                                   autocomplete="off"
                                   placeholder="Type karigar name or mobile...">
                            <div id="juKarigarDropdown" class="ju-customer-dropdown d-none"></div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Mobile Number</label>
                            <input type="tel"
                                   name="new_karigar_phone"
                                   id="assignKarigarPhone"
                                   maxlength="10"
                                   inputmode="numeric"
                                   autocomplete="tel-national"
                                   class="form-control ju-rounded-input ju-phone-input"
                                   placeholder="10-digit mobile">
                        </div>
                    </div>
                </div>

                {{-- Job Details --}}
                <div>
                    <div class="fw-semibold small text-uppercase text-muted mb-2" style="letter-spacing:0.04em;">Job Details</div>
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Assign Qty *</label>
                            <input id="assignQtyInput" type="number" min="1" name="assign_qty" class="form-control ju-rounded-input" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Issue Weight (g) *</label>
                            <input id="assignIssuedGoldWt" type="number" step="0.001" min="0" name="issued_gold_wt" class="form-control ju-rounded-input" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Issue Date *</label>
                            <input type="date" name="issue_date" id="assignIssueDate" class="form-control ju-rounded-input" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Expected Completion</label>
                            <input type="date" name="expected_completion_date" id="assignExpectedDate" class="form-control ju-rounded-input">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Labour Rate (&#8377;)</label>
                            <input type="number" step="0.01" min="0" name="labour_rate" id="assignLabourRate" class="form-control ju-rounded-input" placeholder="0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Labour Type</label>
                            <select name="labour_type" id="assignLabourType" class="form-select ju-rounded-input">
                                <option value="per_gram">Per Gram</option>
                                <option value="per_piece">Per Piece</option>
                                <option value="fixed">Fixed</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Total Labour Amount (&#8377;)</label>
                            <input type="number" step="0.01" min="0" name="total_labour_amount" id="assignTotalLabour" class="form-control ju-rounded-input bg-light fw-bold" value="0.00" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <input type="text" name="remarks" class="form-control ju-rounded-input" placeholder="Optional instructions for karigar">
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top bg-white rounded-bottom-4 px-4 py-3">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-erp-primary px-4">Create Karigar Job</button>
            </div>
        </form>
    </div>
</div>

{{-- Open PDF Preview Selection Modal (Matches Reference Screenshot 3) --}}
<div class="modal fade" id="pdfSelectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content rounded-4 border-0 shadow p-2">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-bold mb-1">Open PDF Preview</h5>
                    <p class="text-muted small mb-0">Choose the order list to preview:</p>
                </div>
                <button type="button" class="ju-close-btn" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="modal-body d-flex flex-column gap-2 pt-2">
                @php
                    $exportCategories = [
                        ['key' => 'karigar_list', 'tab' => 'karigar_work', 'title' => 'Karigar List', 'desc' => 'Orders assigned to karigars', 'icon' => 'bi-tools'],
                        ['key' => 'all_orders', 'tab' => 'all', 'title' => 'All Orders', 'desc' => 'New and pending orders', 'icon' => 'bi-inboxes'],
                        ['key' => 'billing_list', 'tab' => 'ready_for_sale', 'title' => 'Billing List', 'desc' => 'Orders ready for billing and delivery', 'icon' => 'bi-box-seam'],
                        ['key' => 'master_orders', 'tab' => 'master', 'title' => 'Master Orders', 'desc' => 'All orders combined', 'icon' => 'bi-clipboard-check'],
                    ];
                @endphp
                @foreach ($exportCategories as $cat)
                    <a href="{{ route('orders.export.pdf', array_merge(request()->query(), ['category' => $cat['key']])) }}"
                       target="_blank"
                       rel="noopener"
                       class="ju-export-card text-decoration-none ju-pdf-category-link">
                        <span class="ju-export-ic"><i class="bi {{ $cat['icon'] }}"></i></span>
                        <span class="flex-grow-1 text-start">
                            <span class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-dark">{{ $cat['title'] }}</span>
                                @if ($activeTab === $cat['tab'])
                                    <span class="ju-current-view-badge">Current View</span>
                                @endif
                            </span>
                            <span class="small text-muted d-block">{{ $cat['desc'] }}</span>
                        </span>
                        <span class="ju-export-count">{{ $reportCounts[$cat['key']] ?? 0 }} orders</span>
                        <i class="bi bi-chevron-right text-warning"></i>
                    </a>
                @endforeach
            </div>
            <div class="modal-footer border-0 pt-1">
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

{{-- Export Excel Selection Modal --}}
<div class="modal fade" id="excelSelectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content rounded-4 border-0 shadow p-2">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-bold mb-1">Export Excel</h5>
                    <p class="text-muted small mb-0">Choose the order list to download as .xlsx:</p>
                </div>
                <button type="button" class="ju-close-btn" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="modal-body d-flex flex-column gap-2 pt-2">
                @foreach ($exportCategories as $cat)
                    <a href="{{ route('orders.export.excel', array_merge(request()->query(), ['category' => $cat['key']])) }}"
                       class="ju-export-card text-decoration-none ju-excel-category-link">
                        <span class="ju-export-ic" style="background:#ECFDF5; color:#15803D;"><i class="bi {{ $cat['icon'] }}"></i></span>
                        <span class="flex-grow-1 text-start">
                            <span class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-dark">{{ $cat['title'] }}</span>
                                @if ($activeTab === $cat['tab'])
                                    <span class="ju-current-view-badge">Current View</span>
                                @endif
                            </span>
                            <span class="small text-muted d-block">{{ $cat['desc'] }}</span>
                        </span>
                        <span class="ju-export-count">{{ $reportCounts[$cat['key']] ?? 0 }} orders</span>
                        <i class="bi bi-download text-success"></i>
                    </a>
                @endforeach
            </div>
            <div class="modal-footer border-0 pt-1">
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>
