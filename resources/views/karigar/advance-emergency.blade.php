@extends('layouts.app')

@section('title', 'Advance & Emergency Fund Ledger')

@section('content')
    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span style="width:7px;height:7px;border-radius:50%;background:#FF7900;display:inline-block;"></span>
            <h1 class="h5 fw-bold mb-0" style="color: var(--erp-text);">Advance &amp; Emergency Fund Ledger</h1>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 no-print">
            <button type="button" id="aeOpenIssueModalBtn" class="btn btn-sm bg-white border rounded-pill px-3 fw-bold text-dark shadow-sm" style="font-size: 0.75rem;">
                + ISSUE ADVANCE / EMERGENCY
            </button>

            <div class="dropdown">
                <button class="btn btn-sm rounded-pill px-3 fw-bold text-white shadow-sm dropdown-toggle"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        style="background: #1E293B; font-size: 0.75rem;">
                    <i class="bi bi-list-ul me-1"></i> LIST
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-2">
                    <a href="{{ route('karigar.index') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-briefcase text-warning me-2"></i> Work Jobs
                    </a>
                    <a href="{{ route('karigar.issue-work') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-hammer text-primary me-2"></i> Issue Work
                    </a>
                    <a href="{{ route('karigar.report-page') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-bar-chart-line text-danger me-2"></i> Karigar Report
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Four Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bg-white rounded-4 p-3 border shadow-sm h-100" style="border-top: 2.5px solid #7C3AED !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 40px; height: 40px; background: #F3E8FF; color: #7C3AED;">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 0.68rem;">TOTAL ISSUED (&#8377;)</div>
                        <div class="h5 fw-bold mb-0 text-dark" id="aeSumIssued">&#8377;{{ number_format((float) ($summary['total_issued'] ?? 0), 2) }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Regular + Emergency vouchers</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bg-white rounded-4 p-3 border shadow-sm h-100" style="border-top: 2.5px solid #16A34A !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 40px; height: 40px; background: #DCFCE7; color: #16A34A;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 0.68rem;">TOTAL RECOVERED (&#8377;)</div>
                        <div class="h5 fw-bold mb-0 text-success" id="aeSumRecovered">&#8377;{{ number_format((float) ($summary['total_recovered'] ?? 0), 2) }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Labour deductions &amp; repayments</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bg-white rounded-4 p-3 border shadow-sm h-100" style="border-top: 2.5px solid #DC2626 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 40px; height: 40px; background: #FEE2E2; color: #DC2626;">
                        <i class="bi bi-exclamation-circle-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 0.68rem;">TOTAL OUTSTANDING (&#8377;)</div>
                        <div class="h5 fw-bold mb-0 text-danger" id="aeSumOutstanding">&#8377;{{ number_format((float) ($summary['total_outstanding'] ?? 0), 2) }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Money balance separate from gold</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bg-white rounded-4 p-3 border shadow-sm h-100" style="border-top: 2.5px solid #FF7900 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 40px; height: 40px; background: #FEF3C7; color: #D97706;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 0.68rem;">EMERGENCY OUTSTANDING (&#8377;)</div>
                        <div class="h5 fw-bold mb-0" style="color: #FF7900;" id="aeSumEmergency">&#8377;{{ number_format((float) ($summary['emergency_outstanding'] ?? 0), 2) }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Pending emergency advances</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Search & Filters --}}
    <div class="bg-white rounded-4 p-3 border shadow-sm mb-3">
        <form id="aeFilterForm" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">Search Voucher / Narration / Karigar</label>
                <input type="text" id="aeFilterSearch" class="form-control form-control-sm rounded-3" placeholder="Type here to search" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">Karigar</label>
                <select id="aeFilterKarigar" class="form-select form-select-sm rounded-3">
                    <option value="">All Karigars</option>
                    @foreach ($karigars as $k)
                        <option value="{{ $k->id }}">{{ $k->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">Type</label>
                <select id="aeFilterType" class="form-select form-select-sm rounded-3">
                    <option value="all">All Types</option>
                    <option value="regular_advance">Regular Advance</option>
                    <option value="emergency_fund">Emergency Fund</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">Status</label>
                <select id="aeFilterStatus" class="form-select form-select-sm rounded-3">
                    <option value="all">All</option>
                    <option value="pending">Pending</option>
                    <option value="partial">Partially Recovered</option>
                    <option value="recovered">Cleared</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">From Date</label>
                <input type="date" id="aeFilterFromDate" class="form-control form-control-sm rounded-3">
            </div>
            <div class="col-12 col-md-1">
                <button type="submit" class="btn btn-sm btn-erp-primary w-100 rounded-3 fw-semibold">Go</button>
            </div>
        </form>
    </div>

    {{-- Vouchers Table --}}
    <div class="bg-white rounded-4 border shadow-sm overflow-hidden">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px; background: #ECFDF5; color: #16A34A;">
                    <i class="bi bi-receipt"></i>
                </span>
                <span class="fw-bold text-dark" style="font-size: 0.9rem;">Advance &amp; Emergency Vouchers</span>
                <span class="badge rounded-pill" id="aeTotalBadge" style="background: #FFF4EB; color: #FF7900; font-size: 0.74rem;">{{ $vouchers->total() }}</span>
            </div>
        </div>

        <div id="aeTableLoading" class="d-none text-center py-4 small text-muted">
            <span class="spinner-border spinner-border-sm text-warning me-1"></span> Loading vouchers...
        </div>
        <div id="aeTableError" class="d-none alert alert-danger m-3 small mb-0"></div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr style="font-size: 0.71rem; text-transform: uppercase; color: #6B7280;">
                        <th>Voucher No</th>
                        <th>Date &amp; Time</th>
                        <th>Karigar</th>
                        <th>Against</th>
                        <th>Type</th>
                        <th>Mode / Ref</th>
                        <th>Narration &amp; Recoveries</th>
                        <th class="text-end">Issued (&#8377;)</th>
                        <th class="text-end">Recovered (&#8377;)</th>
                        <th class="text-end">Outstanding (&#8377;)</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody id="aeTableBody">
                    @include('karigar.partials.vouchers_table_rows', ['vouchers' => $vouchers])
                </tbody>
            </table>
        </div>
    </div>

    {{-- Issue Advance / Emergency Modal --}}
    <div class="modal fade" id="aeIssueModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom" style="background: #FFF8F2;">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-wallet2 text-warning me-2"></i>Issue Advance / Emergency Voucher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="aeIssueForm">
                    <input type="hidden" name="voucher_date" value="{{ date('Y-m-d') }}">
                    <div class="modal-body p-4">
                        <div id="aeIssueErrors" class="alert alert-danger d-none small"></div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Voucher Number</label>
                                <input type="text" id="aeVoucherNo" class="form-control form-control-sm fw-bold bg-light" value="{{ $nextVoucherNo }}" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Date &amp; Time</label>
                                <input type="text" class="form-control form-control-sm bg-light" value="{{ date('d-m-Y H:i') }}" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Select Karigar *</label>
                                <select name="karigar_id" id="aeIssueKarigar" class="form-select form-select-sm" required>
                                    <option value="">-- Choose Karigar --</option>
                                    @foreach ($karigars as $k)
                                        <option value="{{ $k->id }}">{{ $k->name }} ({{ $k->phone }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Advance Type *</label>
                                <select name="voucher_type" class="form-select form-select-sm" required>
                                    <option value="regular_advance">Regular Advance</option>
                                    <option value="emergency_fund">Emergency Fund</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Against</label>
                                <select id="aeAgainstSelect" class="form-select form-select-sm">
                                    <option value="account">Karigar Account</option>
                                    <option value="job">Work Job</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-none" id="aeJobSelectWrap">
                                <label class="form-label small fw-semibold">Select Job Number</label>
                                <select name="karigar_job_id" id="aeIssueJobId" class="form-select form-select-sm">
                                    <option value="">-- Select Work Job --</option>
                                    @foreach ($jobs as $jb)
                                        <option value="{{ $jb->id }}">{{ $jb->job_no }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Amount (&#8377;) *</label>
                                <input type="number" step="0.01" min="1" name="amount" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Payment Mode *</label>
                                <select name="payment_mode" id="aeIssueMode" class="form-select form-select-sm" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Bank">Bank / Online</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-none" id="aeIssueBankWrap">
                                <label class="form-label small fw-semibold">Bank Account *</label>
                                <select name="bank_account_id" id="aeIssueBank" class="form-select form-select-sm">
                                    <option value="">-- Select Bank --</option>
                                    @foreach ($bankAccounts as $bank)
                                        <option value="{{ $bank->id }}">{{ $bank->bank_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Payment Reference</label>
                                <input type="text" name="payment_reference" class="form-control form-control-sm" placeholder="UTR / Ref No (optional)">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Narration / Reason *</label>
                                <textarea name="narration" rows="2" class="form-control form-control-sm" required placeholder="Mandatory reason for advance or emergency fund..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-erp-primary px-4" id="aeIssueSubmitBtn">Issue Advance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Recovery Modal --}}
    <div class="modal fade" id="aeRecoverModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom" style="background: #FFF8F2;">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-arrow-repeat text-success me-2"></i>Recover Advance (<span id="aeRecVoucherNoTitle"></span>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="aeRecoverForm">
                    <input type="hidden" id="aeRecVoucherId">
                    <div class="modal-body p-4">
                        <div id="aeRecErrors" class="alert alert-danger d-none small"></div>
                        <div class="row g-2 mb-3 p-2 rounded-3 border bg-light small">
                            <div class="col-md-3">Recovery No: <strong id="aeRecNo">{{ $nextRecoveryNo }}</strong></div>
                            <div class="col-md-3">Karigar: <strong id="aeRecKarigarName"></strong></div>
                            <div class="col-md-2">Issued: <strong id="aeRecIssued"></strong></div>
                            <div class="col-md-2">Recovered: <strong class="text-success" id="aeRecPrev"></strong></div>
                            <div class="col-md-2">Outstanding: <strong class="text-danger" id="aeRecOutstanding"></strong></div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Recovery Amount (&#8377;) *</label>
                                <input type="number" step="0.01" min="0.01" name="amount" id="aeRecAmount" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Recovery Type *</label>
                                <select name="recovery_method" id="aeRecMethod" class="form-select form-select-sm" required>
                                    <option value="cash">Direct Repayment (Cash)</option>
                                    <option value="bank">Direct Repayment (Bank)</option>
                                    <option value="labour_deduction">Labour Deduction</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Recovery Date *</label>
                                <input type="date" name="recovery_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>

                            <div class="col-md-4 d-none" id="aeRecBankWrap">
                                <label class="form-label small fw-semibold">Bank Account *</label>
                                <select name="bank_account_id" id="aeRecBank" class="form-select form-select-sm">
                                    <option value="">-- Select Bank --</option>
                                    @foreach ($bankAccounts as $bank)
                                        <option value="{{ $bank->id }}">{{ $bank->bank_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 d-none" id="aeRecJobWrap">
                                <label class="form-label small fw-semibold">Linked Work Job</label>
                                <select name="karigar_job_id" id="aeRecJobId" class="form-select form-select-sm">
                                    <option value="">-- Select Work Job --</option>
                                    @foreach ($jobs as $jb)
                                        <option value="{{ $jb->id }}" data-payable="{{ max(0, (float)$jb->total_labour_amount + (float)$jb->other_charges - (float)$jb->labour_paid_amount) }}">
                                            {{ $jb->job_no }} (Payable: &#8377;{{ number_format(max(0, (float)$jb->total_labour_amount + (float)$jb->other_charges - (float)$jb->labour_paid_amount), 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Reference No</label>
                                <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="UTR / Receipt Ref">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Remarks</label>
                                <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Optional recovery notes">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4" id="aeRecoverSubmitBtn">Save Recovery</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.AE_CONFIG = {
            routes: {
                vouchers: @json(route('karigar.vouchers.index')),
                storeVoucher: @json(route('karigar.vouchers.store')),
                baseUrl: @json(url('/karigar')),
            },
        };
    </script>
    <script src="{{ asset('js/advance-emergency.js') }}?v={{ filemtime(public_path('js/advance-emergency.js')) }}"></script>
@endpush
