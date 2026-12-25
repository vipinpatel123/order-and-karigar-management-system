@extends('layouts.app')

@section('title', 'Issue Karigar Work — ' . $nextJobNo)

@section('content')
    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0"
                 style="width: 36px; height: 36px; background: #FF7900;">
                <i class="bi bi-hammer"></i>
            </div>
            <h1 class="h4 fw-bold mb-0" style="color: var(--erp-text);">
                Issue Karigar Work &mdash; <span style="color: #FF7900;">{{ $nextJobNo }}</span>
            </h1>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 no-print">
            <a href="{{ route('karigar.index') }}" class="btn btn-sm bg-white border rounded-pill px-3 fw-bold text-dark shadow-sm">
                Work Jobs
            </a>

            <div class="dropdown">
                <button class="btn btn-sm rounded-pill px-3 fw-bold text-white shadow-sm dropdown-toggle"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        style="background: #1E293B;">
                    <i class="bi bi-list-ul me-1"></i> List
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-2">
                    <a href="{{ route('karigar.index') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-briefcase text-warning me-2"></i> Work Jobs
                    </a>
                    <a href="{{ route('karigar.advance-emergency') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-cash-stack text-primary me-2"></i> Advance &amp; Emergency
                    </a>
                    <a href="{{ route('karigar.report-page') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-bar-chart-line text-danger me-2"></i> Karigar Report
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div id="iwFormErrors" class="alert alert-danger d-none small rounded-3 mb-3"></div>

    <form id="issueWorkForm">
        <input type="hidden" name="issue_date" id="iwIssueDate" value="{{ date('Y-m-d') }}">

        {{-- Section 2: Job Details --}}
        <div class="bg-white rounded-4 border shadow-sm p-3 mb-3">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center"
                          style="width: 28px; height: 28px; background: #F3E8FF; color: #7C3AED;">
                        <i class="bi bi-person-fill"></i>
                    </span>
                    <span class="fw-bold text-dark">Job Details</span>
                </div>
                <span class="badge rounded-pill px-3 py-1" style="background: #F3E8FF; color: #6D28D9; font-size: 0.74rem;">
                    Auto Job No: {{ $nextJobNo }}
                </span>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold mb-1">Select Karigar <span class="text-danger">*</span></label>
                    <select name="karigar_id" id="iwKarigarSelect" class="form-select form-select-sm rounded-3" required>
                        <option value="">-- Choose Karigar --</option>
                        @foreach ($karigars as $k)
                            <option value="{{ $k->id }}">{{ $k->name }} ({{ $k->phone }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1">Job Number</label>
                    <input type="text" class="form-control form-control-sm rounded-3 fw-bold text-center"
                           style="background: #FFF8F2; color: #FF7900;" value="{{ $nextJobNo }}" readonly>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1">Date &amp; Time (Auto)</label>
                    <input type="text" id="iwDateTimeDisplay" class="form-control form-control-sm rounded-3 bg-light"
                           value="{{ date('d-m-Y H:i') }}" readonly>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1">Default CD Purity</label>
                    @php $defCd = number_format((float) ($karigarSetting->default_cd_purity ?? 99.50), 2, '.', ''); @endphp
                    <select id="iwDefaultCdPurity" class="form-select form-select-sm rounded-3">
                        <option value="99.50" {{ $defCd === '99.50' ? 'selected' : '' }}>99.50</option>
                        <option value="99.90" {{ $defCd === '99.90' ? 'selected' : '' }}>99.90</option>
                        <option value="99.99" {{ $defCd === '99.99' ? 'selected' : '' }}>99.99</option>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1">Expected Delivery</label>
                    @php $defDays = (int) ($karigarSetting->default_delivery_days ?? 7); @endphp
                    <input type="date" name="expected_completion_date" id="iwExpectedDate" class="form-control form-control-sm rounded-3" value="{{ $defDays > 0 ? date('Y-m-d', strtotime("+{$defDays} days")) : '' }}">
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold mb-1">Gold Stock Source (Stock &amp; Daybook)</label>
                    @php $defSrc = $karigarSetting->default_stock_source ?? 'bullion'; @endphp
                    <select name="stock_source" id="iwStockSource" class="form-select form-select-sm rounded-3">
                        <option value="bullion" {{ $defSrc === 'bullion' ? 'selected' : '' }}>Bullion Gold (Avail: {{ number_format((float) ($stockBalances['bullion'] ?? 0), 3) }} g)</option>
                        <option value="kacha" {{ $defSrc === 'kacha' ? 'selected' : '' }}>Kacha Gold (Avail: {{ number_format((float) ($stockBalances['kacha'] ?? 0), 3) }} g)</option>
                    </select>
                </div>

                <div class="col-12 col-md-5">
                    <div class="form-check p-2 px-3 rounded-3 border bg-light d-flex align-items-center gap-2">
                        <input class="form-check-input m-0" type="checkbox" name="deduct_from_stock" id="iwDeductStock" value="1" {{ ! empty($karigarSetting->deduct_shop_stock_default) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="iwDeductStock">
                            <span class="fw-bold text-dark d-block">Deduct from Shop Gold Stock</span>
                            <span class="text-muted" style="font-size: 0.72rem;">(Syncs Stock, Daybook &amp; Karigar Udhar)</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 3: Item Rows --}}
        <div class="bg-white rounded-4 border shadow-sm p-3 mb-3 position-relative">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-2 d-inline-flex align-items-center justify-content-center"
                          style="width: 28px; height: 28px; background: #FFF4EB; color: #FF7900;">
                        <i class="bi bi-layers-fill"></i>
                    </span>
                    <span class="fw-bold text-dark">Item Rows</span>
                    <span class="text-muted small">(Less Wt excludes stones)</span>
                </div>

                <div class="d-flex align-items-center gap-2 position-relative">
                    <button type="button" id="iwFormulasBtn" class="btn btn-sm text-white fw-semibold rounded-3 px-3" style="background: #FF7900;">
                        <i class="bi bi-calculator me-1"></i> Formulas
                    </button>
                    <button type="button" id="iwAddRowBtn" class="btn btn-sm bg-white border fw-semibold rounded-3 px-3 text-dark">
                        + Add Item Row
                    </button>

                    {{-- Formulas Popover (Closed by default) --}}
                    <div id="iwFormulasPopover" class="d-none bg-white border rounded-4 shadow-lg p-3 position-absolute end-0"
                         style="top: 42px; width: 320px; z-index: 1050;">
                        <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom">
                            <span class="fw-bold text-dark small"><i class="bi bi-calculator text-warning me-1"></i> Gold &amp; CD Calculation Formulas</span>
                            <button type="button" class="btn-close btn-sm" id="iwCloseFormulasBtn" aria-label="Close"></button>
                        </div>
                        <div class="small">
                            <div class="fw-bold text-muted" style="font-size: 0.68rem;">NET WEIGHT</div>
                            <div class="fw-semibold text-dark">Net WT = Gross WT &minus; Less WT &minus; Stone WT</div>
                            <div class="text-muted mb-2" style="font-size: 0.72rem;">Less WT excludes stones so that stone weight is deducted only once.</div>

                            <div class="fw-bold text-muted" style="font-size: 0.68rem;">FINE WEIGHT (SETTLEMENT)</div>
                            <div class="fw-semibold text-dark mb-2">Fine WT = Net WT &times; (Tunch % + Wastage %) &divide; 100</div>

                            <div class="fw-bold text-muted" style="font-size: 0.68rem;">CD WEIGHT</div>
                            <div class="fw-semibold text-dark">CD WT = Fine WT &times; 100 &divide; CD Purity</div>
                            <div class="text-muted mb-2" style="font-size: 0.72rem;">Allowed CD Purities: 99.50, 99.90 and 99.99.</div>

                            <div class="p-2 rounded-3 border" style="background: #FFF8F2; font-size: 0.73rem;">
                                <div class="fw-bold text-warning mb-1">EXAMPLE</div>
                                <div>Net Weight: 95 g &middot; Tunch: 92% &middot; Wastage: 4% &middot; CD Purity: 99.50%</div>
                                <div class="fw-bold text-dark mt-1">Fine Weight: 91.200 g &middot; CD Weight: 91.658 g</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0" style="min-width: 1080px;">
                    <thead class="table-light">
                        <tr style="font-size: 0.7rem; text-transform: uppercase; color: #6B7280;">
                            <th style="width: 38px;">#</th>
                            <th style="min-width: 175px;">Item Name</th>
                            <th style="width: 72px;">PCS</th>
                            <th style="width: 95px;">Gross WT</th>
                            <th style="width: 90px;">Less WT</th>
                            <th style="width: 90px;">Stone WT</th>
                            <th style="width: 95px; background: #F5F3FF; color: #6D28D9;">Net WT</th>
                            <th style="width: 85px;">Tunch %</th>
                            <th style="width: 88px;">Wastage %</th>
                            <th style="width: 95px; background: #F0FDF4; color: #15803D;">Fine WT</th>
                            <th style="width: 95px;">CD Purity</th>
                            <th style="width: 95px; background: #FFF7ED; color: #C2410C;">CD WT</th>
                            <th style="width: 44px;"></th>
                        </tr>
                    </thead>
                    <tbody id="iwItemsBody"></tbody>
                    <tfoot>
                        <tr class="fw-bold bg-light" style="font-size: 0.82rem;">
                            <td colspan="2" class="text-end text-muted">TOTALS</td>
                            <td class="text-center" id="iwTotPcs">0</td>
                            <td class="text-end" id="iwTotGross">0.000</td>
                            <td class="text-end" id="iwTotLess">0.000</td>
                            <td class="text-end" id="iwTotStone">0.000</td>
                            <td class="text-end" style="background: #F5F3FF; color: #6D28D9;" id="iwTotNet">0.000</td>
                            <td class="text-center text-muted">&mdash;</td>
                            <td class="text-center text-muted">&mdash;</td>
                            <td class="text-end" style="background: #F0FDF4; color: #15803D;" id="iwTotFine">0.000</td>
                            <td class="text-center text-muted">&mdash;</td>
                            <td class="text-end" style="background: #FFF7ED; color: #C2410C;" id="iwTotCd">0.000</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Section 6: Remarks & Submit --}}
        <div class="bg-white rounded-4 border shadow-sm p-3">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-9">
                    <label class="form-label small fw-bold mb-1">
                        <i class="bi bi-chat-square-text text-warning me-1"></i> Job Remarks / Instructions
                    </label>
                    <input type="text" name="remarks" id="iwRemarks" class="form-control form-control-sm rounded-3"
                           placeholder="Optional instructions or notes for this work issue...">
                </div>
                <div class="col-12 col-md-3">
                    <button type="button" id="iwSubmitTriggerBtn" class="btn btn-erp-primary w-100 rounded-3 fw-bold py-2">
                        <i class="bi bi-check-circle me-1"></i> Issue Work ({{ $nextJobNo }})
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- Datalist for Item Master --}}
    <datalist id="iwItemMasterList">
        @foreach ($productNames as $pname)
            <option value="{{ $pname }}"></option>
        @endforeach
    </datalist>

    {{-- Confirmation Modal --}}
    <div class="modal fade" id="iwConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom" style="background: #FFF8F2;">
                    <h6 class="modal-title fw-bold text-dark">Confirm Issue Work</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 small">
                    Issue Karigar Job <strong>{{ $nextJobNo }}</strong> with <strong id="iwConfirmFine">0.000 g</strong> Fine WT (<strong id="iwConfirmCd">0.000 g</strong> CD)?
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-erp-primary px-3" id="iwConfirmSubmitBtn">Confirm &amp; Issue</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Optional Link Order Modal --}}
    <div class="modal fade" id="iwLinkOrderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom" style="background: #FFF8F2;">
                    <h6 class="modal-title fw-bold text-dark"><i class="bi bi-link-45deg text-warning me-1"></i> Optional: Link Customer Order Item</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    @if ($orderItems->isEmpty())
                        <div class="text-center text-muted py-4 small">No unassigned customer order items available.</div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($orderItems as $oi)
                                <button type="button" class="list-group-item list-group-item-action iw-pick-order-item d-flex justify-content-between align-items-center"
                                        data-id="{{ $oi->id }}"
                                        data-label="{{ $oi->order?->order_no }} - {{ $oi->item_name }}"
                                        data-name="{{ $oi->item_name }}"
                                        data-qty="{{ max(1, $oi->qty - $oi->assigned_qty) }}"
                                        data-gross="{{ $oi->gross_wt }}"
                                        data-purity="{{ $oi->purity_pct }}">
                                    <div>
                                        <div class="fw-semibold small">{{ $oi->order?->order_no }} &middot; {{ $oi->item_name }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">{{ $oi->order?->customer?->name }} &middot; Qty: {{ max(1, $oi->qty - $oi->assigned_qty) }} &middot; Gross: {{ number_format((float)$oi->gross_wt, 3) }}g</div>
                                    </div>
                                    <span class="badge bg-warning text-dark">Link</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.ISSUE_WORK_CONFIG = {
            storeUrl: @json(route('karigar.jobs.store')),
            workJobsUrl: @json(route('karigar.index')),
            stockBalances: @json($stockBalances),
            productNames: @json($productNames),
        };
    </script>
    <script src="{{ asset('js/issue-work.js') }}?v={{ filemtime(public_path('js/issue-work.js')) }}"></script>
@endpush
