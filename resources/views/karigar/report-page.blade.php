@extends('layouts.app')

@section('title', 'Karigar-Wise Work & Ledger Report')

@section('content')
    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span style="width:7px;height:7px;border-radius:50%;background:#FF7900;display:inline-block;"></span>
            <h1 class="h5 fw-bold mb-0" style="color: var(--erp-text);">Karigar-Wise Work &amp; Ledger Report</h1>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 no-print">
            <a href="{{ route('karigar.issue-work') }}" class="btn btn-sm bg-white border rounded-pill px-3 fw-bold text-dark shadow-sm" style="font-size: 0.75rem;">
                ISSUE WORK
            </a>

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
                    <a href="{{ route('karigar.advance-emergency') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-cash-stack text-success me-2"></i> Advance &amp; Emergency
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Search & Filters --}}
    <div class="bg-white rounded-4 p-3 border shadow-sm mb-3">
        <form id="krFilterForm" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">View Mode</label>
                <select id="krViewMode" class="form-select form-select-sm rounded-3">
                    <option value="till_date" selected>Till Date (All Time)</option>
                    <option value="date_range">Date Range</option>
                    <option value="as_of_date">As of Date</option>
                </select>
            </div>

            <div class="col-6 col-md-2 d-none" id="krAsOfWrap">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">As of Date</label>
                <input type="date" id="krAsOfDate" class="form-control form-control-sm rounded-3" value="{{ date('Y-m-d') }}">
            </div>

            <div class="col-6 col-md-2 d-none" id="krFromWrap">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">From Date</label>
                <input type="date" id="krFromDate" class="form-control form-control-sm rounded-3">
            </div>

            <div class="col-6 col-md-2 d-none" id="krToWrap">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">To Date</label>
                <input type="date" id="krToDate" class="form-control form-control-sm rounded-3">
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">Karigar</label>
                <select id="krKarigarId" class="form-select form-select-sm rounded-3">
                    <option value="">All Karigars</option>
                    @foreach ($karigars as $k)
                        <option value="{{ $k->id }}">{{ $k->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.74rem;">Search</label>
                <input type="text" id="krSearch" class="form-control form-control-sm rounded-3" placeholder="Name / mobile...">
            </div>

            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-sm btn-erp-primary px-4 rounded-3 fw-semibold">Apply</button>
            </div>
        </form>
    </div>

    {{-- Four Compact Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bg-white rounded-4 p-3 border shadow-sm h-100" style="border-top: 2.5px solid #7C3AED !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 40px; height: 40px; background: #F3E8FF; color: #7C3AED;">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 0.68rem;">JOBS (TOT / OPEN / DONE)</div>
                        <div class="h5 fw-bold mb-0 text-dark">
                            <span id="krSumJobsTot">{{ $totals['jobs_total'] }}</span>
                            <span class="fw-normal text-muted" style="font-size: 0.74rem;" id="krSumJobsSplit">({{ $totals['jobs_open'] }} open &middot; {{ $totals['jobs_done'] }} done)</span>
                        </div>
                        <div class="text-muted" style="font-size: 0.72rem;" id="krSumPcs">
                            Pcs: {{ $totals['pcs_issued'] }} Iss &middot; {{ $totals['pcs_received'] }} Rec &middot; {{ $totals['pcs_pending'] }} Pend
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bg-white rounded-4 p-3 border shadow-sm h-100" style="border-top: 2.5px solid #FF7900 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 40px; height: 40px; background: #FEF3C7; color: #D97706;">
                        <i class="bi bi-coin"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 0.68rem;">OPEN PENDING GOLD (CD)</div>
                        <div class="h5 fw-bold mb-0 text-dark" id="krSumPendingCd">{{ number_format((float) $totals['pending_cd'], 3) }} g</div>
                        <div class="text-muted" style="font-size: 0.72rem;" id="krSumIssRecCd">
                            Issued {{ number_format((float) $totals['issued_cd'], 3) }} g &middot; Rec {{ number_format((float) $totals['received_cd'], 3) }} g
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bg-white rounded-4 p-3 border shadow-sm h-100" style="border-top: 2.5px solid #FF7900 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 40px; height: 40px; background: #FFF4EB; color: #FF7900;">
                        <i class="bi bi-scale"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 0.68rem;">CLOSED GOLD SETTLEMENT</div>
                        <div class="h5 fw-bold mb-0" id="krSumGiveTake">
                            <span class="text-success">+{{ number_format((float) $totals['settled_give'], 3) }}</span>
                            <span class="text-muted">/</span>
                            <span class="text-danger">-{{ number_format((float) $totals['settled_take'], 3) }}</span>
                        </div>
                        <div class="text-muted" style="font-size: 0.72rem;">Give to Karigar / Take Back (g CD)</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bg-white rounded-4 p-3 border shadow-sm h-100" style="border-top: 2.5px solid #16A34A !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 40px; height: 40px; background: #DCFCE7; color: #16A34A;">
                        <span class="fw-bold small">Rs</span>
                    </div>
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 0.68rem;">ADVANCE OUTSTANDING (&#8377;)</div>
                        <div class="h5 fw-bold mb-0 text-danger" id="krSumAdvOut">&#8377;{{ number_format((float) $totals['advance_outstanding'], 2) }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;" id="krSumAdvIssRec">
                            Issued &#8377;{{ number_format((float) $totals['advance_issued'], 2) }} &middot; Rec &#8377;{{ number_format((float) $totals['advance_recovered'], 2) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Karigar Summary Table --}}
    <div class="bg-white rounded-4 border shadow-sm overflow-hidden">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px; background: #F3E8FF; color: #7C3AED;">
                    <i class="bi bi-people-fill"></i>
                </span>
                <span class="fw-bold text-dark" style="font-size: 0.9rem;">Karigar Summary</span>
                <span class="badge rounded-pill" id="krKarigarCountBadge" style="background: #F3E8FF; color: #6D28D9; font-size: 0.74rem;">{{ $karigarCount }} Karigars</span>
            </div>
            <span class="badge rounded-pill px-3 py-1" id="krModeBadge" style="background: #FFF4EB; color: #D97706; font-size: 0.74rem;">Till Date</span>
        </div>

        <div id="krLoading" class="d-none text-center py-4 small text-muted">
            <span class="spinner-border spinner-border-sm text-warning me-1"></span> Loading report...
        </div>
        <div id="krError" class="d-none alert alert-danger m-3 small mb-0"></div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr style="font-size: 0.71rem; text-transform: uppercase; color: #6B7280;">
                        <th>Karigar</th>
                        <th class="text-center">Jobs (Tot / Open / Done)</th>
                        <th class="text-center">PCS (Iss / Rec / Pend)</th>
                        <th class="text-end">Issued CD</th>
                        <th class="text-end">Received CD</th>
                        <th class="text-end">Pending CD</th>
                        <th class="text-end">Settled Give / Take</th>
                        <th class="text-end">Advance Out (&#8377;)</th>
                        <th class="text-end">Account</th>
                    </tr>
                </thead>
                <tbody id="krTableBody">
                    @include('karigar.partials.report_table_rows', ['rows' => $rows, 'totals' => $totals])
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.KARIGAR_REPORT_CONFIG = {
            reportUrl: @json(route('karigar.reports.index')),
        };
    </script>
    <script src="{{ asset('js/karigar-report.js') }}?v={{ filemtime(public_path('js/karigar-report.js')) }}"></script>
@endpush
