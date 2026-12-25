@extends('layouts.app')

@section('title', 'Karigar Work Jobs')

@section('content')
    {{-- Page Header with Subtle Decorative Ring Accent --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3 position-relative rounded-4 p-2 px-3"
         style="background: linear-gradient(90deg, rgba(255,255,255,0) 55%, rgba(255,244,235,0.85) 100%);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-3 d-flex align-items-center justify-content-center text-white flex-shrink-0 shadow-sm"
                 style="width: 36px; height: 36px; background: #FF7900;">
                <i class="bi bi-hammer"></i>
            </div>
            <h1 class="h4 fw-bold mb-0" style="color: var(--erp-text);">Karigar Work Jobs</h1>
        </div>

        <img src="{{ asset('images/order-demos/gold-ring.svg') }}"
             alt=""
             class="d-none d-lg-block position-absolute opacity-25 pointer-events-none"
             style="right: 315px; top: -6px; height: 54px; pointer-events: none;">

        <div class="d-flex flex-wrap align-items-center gap-2 no-print" style="z-index: 2;">
            <div class="dropdown">
                <button class="btn btn-sm bg-white border rounded-3 px-3 py-2 fw-semibold text-dark shadow-sm dropdown-toggle"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download me-1"></i> Export
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-1">
                    <a href="{{ route('karigar.export.pdf') }}" target="_blank" id="kjExportPdfBtn" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-file-earmark-pdf text-danger me-2"></i> Export PDF
                    </a>
                    <a href="{{ route('karigar.export.xlsx') }}" id="kjExportExcelBtn" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-file-earmark-excel text-success me-2"></i> Export Excel
                    </a>
                </div>
            </div>

            <div class="dropdown">
                <button class="btn btn-sm rounded-3 px-3 py-2 fw-semibold text-white shadow-sm dropdown-toggle"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        style="background: #1E293B;">
                    <i class="bi bi-list-ul me-1"></i> List
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-2" style="min-width: 205px;">
                    <a href="{{ route('karigar.advance-emergency') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-cash-stack text-primary me-2"></i> Advance &amp; Emergency
                    </a>
                    <a href="{{ route('karigar.report-page') }}" class="dropdown-item rounded-2 small py-2">
                        <i class="bi bi-bar-chart-line text-danger me-2"></i> Karigar Report
                    </a>
                    <button type="button" class="dropdown-item rounded-2 small py-2" id="kjNavAccountsBtn">
                        <i class="bi bi-person-lines-fill text-info me-2"></i> Karigar Accounts
                    </button>
                    <button type="button" class="dropdown-item rounded-2 small py-2" id="kjOpenDeletedBtn">
                        <i class="bi bi-trash text-danger me-2"></i> Deleted Jobs
                    </button>
                </div>
            </div>

            <button type="button"
                    class="btn btn-sm bg-white rounded-3 px-3 py-2 fw-semibold shadow-sm"
                    style="border: 1.5px solid #FF7900; color: #FF7900;"
                    data-bs-toggle="modal"
                    data-bs-target="#addKarigarModal">
                <i class="bi bi-person-plus me-1"></i> Add Karigar
            </button>

            <a href="{{ route('karigar.issue-work') }}"
               class="btn btn-sm btn-erp-primary rounded-3 px-3 py-2 fw-semibold shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> Issue Work
            </a>

            <a href="{{ route('karigar.settings.index') }}"
               class="btn btn-sm bg-white border rounded-3 px-2 py-2 text-dark shadow-sm"
               title="Karigar Work Settings">
                <i class="bi bi-gear-fill" style="color: #FF7900;"></i>
            </a>
        </div>
    </div>

    <x-alert-messages />

    {{-- Four Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="rounded-4 p-3 shadow-sm h-100 position-relative"
                 style="background: linear-gradient(135deg, #F5F3FF 0%, #FFFFFF 100%); border: 1px solid #DDD6FE;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 46px; height: 46px; background: #EDE9FE; color: #7C3AED;">
                        <i class="bi bi-briefcase-fill fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-dark" style="font-size: 0.82rem;">Total Jobs</span>
                            <i class="bi bi-bar-chart-fill" style="color: #8B5CF6;"></i>
                        </div>
                        <div class="h4 fw-bold mb-1 text-dark" id="kjSumTotalJobs">{{ $summary['total_jobs'] ?? 0 }}</div>
                        <div class="text-muted" style="font-size: 0.74rem;" id="kjSumOpenClosed">
                            Open: {{ $summary['open_jobs'] ?? 0 }} &nbsp;|&nbsp; Closed: {{ $summary['closed_jobs'] ?? 0 }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="rounded-4 p-3 shadow-sm h-100 position-relative"
                 style="background: linear-gradient(135deg, #ECFDF5 0%, #FFFFFF 100%); border: 1px solid #A7F3D0;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 46px; height: 46px; background: #D1FAE5; color: #16A34A;">
                        <i class="bi bi-boxes fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-dark" style="font-size: 0.82rem;">Pieces Tracking</span>
                            <i class="bi bi-bar-chart-fill" style="color: #22C55E;"></i>
                        </div>
                        <div class="h4 fw-bold mb-1 text-dark" id="kjSumIssuedPcs">{{ $summary['issued_pcs'] ?? 0 }}</div>
                        <div class="text-muted" style="font-size: 0.74rem;" id="kjSumRecPend">
                            Issued: {{ $summary['issued_pcs'] ?? 0 }} | Rec: {{ $summary['received_pcs'] ?? 0 }} | <span class="text-danger fw-semibold">Pend: {{ $summary['pending_pcs'] ?? 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="rounded-4 p-3 shadow-sm h-100 position-relative"
                 style="background: linear-gradient(135deg, #FFFBEB 0%, #FFFFFF 100%); border: 1px solid #FDE68A;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 46px; height: 46px; background: #FEF3C7; color: #D97706;">
                        <i class="bi bi-coin fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-dark" style="font-size: 0.82rem;">Issued CD Gold</span>
                            <i class="bi bi-bar-chart-fill" style="color: #F59E0B;"></i>
                        </div>
                        <div class="h4 fw-bold mb-1 text-dark" id="kjSumIssuedCd">{{ number_format((float) ($summary['issued_cd_gold'] ?? 0), 3) }} g</div>
                        <div class="text-muted" style="font-size: 0.74rem;">Settlement CD Wt across filtered jobs</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="rounded-4 p-3 shadow-sm h-100 position-relative"
                 style="background: linear-gradient(135deg, #FFF1F2 0%, #FFFFFF 100%); border: 1px solid #FECDD3;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 46px; height: 46px; background: #FFE4E6; color: #DC2626;">
                        <i class="bi bi-clock-fill fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-dark" style="font-size: 0.82rem;">Open Pending Gold (CD)</span>
                            <i class="bi bi-bar-chart-fill" style="color: #EF4444;"></i>
                        </div>
                        <div class="h4 fw-bold mb-1 text-danger" id="kjSumPendingCd">{{ number_format((float) ($summary['open_pending_cd_gold'] ?? 0), 3) }} g</div>
                        <div class="text-muted" style="font-size: 0.74rem;">Unclosed karigar balance</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Search & Filters Bar --}}
    <div class="bg-white rounded-4 p-2 px-3 border shadow-sm mb-3">
        <form id="kjFilterForm" class="d-flex flex-wrap flex-xl-nowrap align-items-center gap-2">
            <div class="flex-grow-1" style="min-width: 190px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" id="kjFilterSearch" class="form-control border-start-0" placeholder="Type here to search" value="{{ $filters['search'] ?? '' }}">
                </div>
            </div>
            <div style="min-width: 155px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-person"></i></span>
                    <select id="kjFilterKarigar" class="form-select border-start-0">
                        <option value="">All Karigars</option>
                        @foreach ($karigars as $k)
                            <option value="{{ $k->id }}" {{ (string) ($filters['karigar_id'] ?? '') === (string) $k->id ? 'selected' : '' }}>{{ $k->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="min-width: 145px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-warning"><i class="bi bi-activity"></i></span>
                    <select id="kjFilterStatus" class="form-select border-start-0">
                        <option value="all">All Status</option>
                        <option value="open" {{ ($filters['status'] ?? '') === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="closed" {{ ($filters['status'] ?? '') === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
            </div>
            <div style="min-width: 138px;">
                <input type="date" id="kjFilterFromDate" class="form-control form-control-sm" title="From Date" value="{{ $filters['from_date'] ?? '' }}">
            </div>
            <div style="min-width: 138px;">
                <input type="date" id="kjFilterToDate" class="form-control form-control-sm" title="To Date" value="{{ $filters['to_date'] ?? '' }}">
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <button type="submit" class="btn btn-sm btn-erp-primary px-3 fw-semibold d-flex align-items-center gap-1 text-nowrap">
                    <i class="bi bi-funnel"></i> Go
                </button>
                <button type="button" id="kjResetFiltersBtn" class="btn btn-sm bg-white border px-3 text-dark d-flex align-items-center gap-1 text-nowrap" title="Reset">
                    <i class="bi bi-arrow-clockwise"></i> Reset
                </button>
            </div>
        </form>
    </div>

    {{-- Issued Work Jobs Table / Card Container --}}
    <div class="bg-white rounded-4 border shadow-sm overflow-hidden position-relative">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px; background: #FFF4EB; color: #FF7900;">
                    <i class="bi bi-database"></i>
                </span>
                <span class="fw-bold text-dark" style="font-size: 0.92rem;">Issued Work Jobs</span>
                <span class="badge rounded-pill text-white" id="kjTableTotalBadge" style="background: #FF7900; font-size: 0.72rem;">{{ $jobs->total() }}</span>
            </div>

            <div class="btn-group btn-group-sm" role="group" aria-label="View Switch">
                <button type="button" id="kjViewTableBtn" class="btn border fw-semibold" style="background: #FFF4EB; color: #FF7900;">
                    <i class="bi bi-grid-3x2-gap-fill me-1"></i> Table
                </button>
                <button type="button" id="kjViewCardBtn" class="btn bg-white border fw-semibold text-muted">
                    <i class="bi bi-grid me-1"></i> Card
                </button>
            </div>
        </div>

        <div id="kjTableLoading" class="d-none text-center py-4 small text-muted">
            <span class="spinner-border spinner-border-sm text-warning me-1"></span> Loading work jobs...
        </div>
        <div id="kjTableError" class="d-none alert alert-danger m-3 small mb-0"></div>

        <div id="kjTableViewWrap" class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr style="font-size: 0.72rem; color: #475569;">
                        <th style="width: 34px;"><input type="checkbox" class="form-check-input" id="kjSelectAllRows"></th>
                        <th>Job No</th>
                        <th>Date &amp; Time</th>
                        <th>Karigar</th>
                        <th>Items</th>
                        <th class="text-center">PCS (Iss / Rec / Pend)</th>
                        <th class="text-end">Net WT</th>
                        <th class="text-end">Fine WT</th>
                        <th class="text-end">CD Purity</th>
                        <th class="text-end">Issued CD</th>
                        <th class="text-end">Pending / Settlement</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody id="kjTableBody">
                    @include('karigar.partials.jobs_table_rows', ['jobs' => $jobs])
                </tbody>
            </table>
        </div>

        <div id="kjCardViewWrap" class="d-none p-3">
            <div class="row g-3" id="kjCardsBody">
                @include('karigar.partials.jobs_cards', ['jobs' => $jobs])
            </div>
        </div>

        <div class="px-3 py-2 border-top" id="kjPaginationWrap">
            @include('karigar.partials.pagination', ['jobs' => $jobs])
        </div>
    </div>

    @include('karigar.partials.modals')
@endsection

@push('scripts')
    <script>
        window.KARIGAR_CONFIG = {
            routes: {
                data: @json(route('karigar.data')),
                searchKarigars: @json(route('karigar.search-karigars')),
                storeKarigar: @json(route('karigar.karigars.store')),
                storeJob: @json(route('karigar.jobs.store')),
                deletedJobs: @json(route('karigar.jobs.deleted')),
                exportPdf: @json(route('karigar.export.pdf')),
                exportXlsx: @json(route('karigar.export.xlsx')),
                baseUrl: @json(url('/karigar')),
            },
            metalMasters: @json($metalMasters),
            jewelleryTypes: @json($jewelleryTypes),
            productNames: @json($productNames),
            bankAccounts: @json($bankAccounts),
            nextJobNo: @json($nextJobNo),
        };
    </script>
    <script src="{{ asset('js/karigar.js') }}?v={{ filemtime(public_path('js/karigar.js')) }}"></script>
@endpush
