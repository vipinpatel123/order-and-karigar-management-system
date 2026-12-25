@extends('layouts.app')

@section('title', 'Karigar Account — ' . $karigar->name)

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white"
                 style="width: 38px; height: 38px; background: #6366F1;">
                {{ strtoupper(substr($karigar->name, 0, 2)) }}
            </div>
            <div>
                <h1 class="h5 fw-bold mb-0">{{ $karigar->name }}</h1>
                <div class="text-muted small">KAR{{ str_pad((string)$karigar->id, 3, '0', STR_PAD_LEFT) }} &middot; {{ $karigar->phone ?? '—' }}</div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('karigar.report-page') }}" class="btn btn-sm bg-white border rounded-pill px-3 fw-semibold text-dark">
                <i class="bi bi-arrow-left me-1"></i> Back to Report
            </a>
            <a href="{{ route('karigar.index') }}" class="btn btn-sm btn-erp-primary rounded-pill px-3 fw-semibold">
                Work Jobs
            </a>
        </div>
    </div>

    <div class="bg-white rounded-4 border shadow-sm p-3">
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#accTabJobs" type="button">
                    Job History ({{ $accountData['job_history']->count() }})
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#accTabGold" type="button">
                    Gold Settlement ({{ $accountData['gold_settlements']->count() }})
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#accTabAdv" type="button">
                    Advance Ledger ({{ $accountData['advance_vouchers']->count() }})
                </button>
            </li>
        </ul>

        <div class="tab-content">
            {{-- Tab 1: Job History --}}
            <div class="tab-pane fade show active" id="accTabJobs">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light small">
                            <tr>
                                <th>Job No</th>
                                <th>Issue Date</th>
                                <th>Expected Delivery</th>
                                <th>Item Details</th>
                                <th class="text-center">PCS (Iss / Rec / Pend)</th>
                                <th class="text-end">Issued Fine</th>
                                <th class="text-end">Received Fine</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse ($accountData['job_history'] as $j)
                                @php
                                    $issFine = (float) $j->items->sum('fine_wt');
                                    $rcvFine = (float) $j->workReceipts->sum('fine_wt');
                                @endphp
                                <tr>
                                    <td class="fw-bold" style="color: #FF7900;">{{ $j->job_no }}</td>
                                    <td>{{ $j->issue_date?->format('d M Y') ?? '—' }}</td>
                                    <td>{{ $j->expected_completion_date?->format('d M Y') ?? '—' }}</td>
                                    <td>{{ $j->items->pluck('item_name')->implode(', ') ?: '—' }}</td>
                                    <td class="text-center">{{ $j->assigned_qty }} / <span class="text-success">{{ $j->received_qty }}</span> / <span class="text-danger">{{ max(0, $j->assigned_qty - $j->received_qty) }}</span></td>
                                    <td class="text-end">{{ number_format($issFine, 3) }} g</td>
                                    <td class="text-end text-success">{{ number_format($rcvFine, 3) }} g</td>
                                    <td><span class="badge bg-light text-dark border">{{ strtoupper(str_replace('_', ' ', $j->status)) }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('karigar.jobs.print', $j) }}" target="_blank" class="btn btn-xs btn-outline-secondary">Print Slip</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted py-4">No jobs found for this Karigar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tab 2: Gold Settlement --}}
            <div class="tab-pane fade" id="accTabGold">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light small">
                            <tr>
                                <th>Job No</th>
                                <th>Settlement Date</th>
                                <th class="text-end">Issued Gold</th>
                                <th class="text-end">Received Gold</th>
                                <th class="text-end">Unused &amp; Scrap</th>
                                <th class="text-end">Agreed Wastage</th>
                                <th class="text-end">Actual Loss</th>
                                <th class="text-end">Give</th>
                                <th class="text-end">Take Back</th>
                                <th class="text-end">CD Purity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse ($accountData['gold_settlements'] as $s)
                                <tr>
                                    <td class="fw-bold">{{ $s->job?->job_no ?? '—' }}</td>
                                    <td>{{ $s->settlement_date?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-end">{{ number_format((float) $s->issued_fine_wt, 3) }} g</td>
                                    <td class="text-end text-success">{{ number_format((float) $s->finished_fine_wt, 3) }} g</td>
                                    <td class="text-end">{{ number_format((float) $s->unused_fine_wt + (float) $s->scrap_fine_wt, 3) }} g</td>
                                    <td class="text-end">{{ number_format((float) $s->agreed_wastage_wt, 3) }} g</td>
                                    <td class="text-end">{{ number_format((float) $s->actual_gold_loss, 3) }} g</td>
                                    <td class="text-end text-success fw-bold">{{ $s->direction === 'give_karigar' ? number_format((float)$s->cd_wt, 3).' g' : '0.000 g' }}</td>
                                    <td class="text-end text-danger fw-bold">{{ $s->direction === 'take_from_karigar' ? number_format((float)$s->cd_wt, 3).' g' : '0.000 g' }}</td>
                                    <td class="text-end">{{ number_format((float) $s->cd_purity, 2) }}%</td>
                                    <td><span class="badge bg-success-subtle text-success">Settled</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="text-center text-muted py-4">No gold settlements recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tab 3: Advance Ledger --}}
            <div class="tab-pane fade" id="accTabAdv">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light small">
                            <tr>
                                <th>Voucher No</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Mode</th>
                                <th class="text-end">Issued (&#8377;)</th>
                                <th class="text-end">Recovered (&#8377;)</th>
                                <th class="text-end">Outstanding (&#8377;)</th>
                                <th>Recovery History</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse ($accountData['advance_vouchers'] as $v)
                                <tr>
                                    <td class="fw-bold" style="color: #FF7900;">{{ $v->voucher_no }}</td>
                                    <td>{{ $v->voucher_date?->format('d M Y') ?? '—' }}</td>
                                    <td>{{ $v->voucher_type === 'emergency_fund' ? 'Emergency Fund' : 'Regular Advance' }}</td>
                                    <td>{{ $v->payment_mode }}</td>
                                    <td class="text-end">&#8377;{{ number_format((float) $v->amount, 2) }}</td>
                                    <td class="text-end text-success">&#8377;{{ number_format((float) $v->recovered_amount, 2) }}</td>
                                    <td class="text-end text-danger fw-bold">&#8377;{{ number_format((float) $v->outstanding_amount, 2) }}</td>
                                    <td>
                                        @forelse ($v->recoveries as $rec)
                                            <div class="text-success">{{ $rec->recovery_no ?? '' }} &#8377;{{ number_format((float)$rec->amount, 2) }} ({{ $rec->recovery_date?->format('d M') }})</div>
                                        @empty
                                            <span class="text-muted">—</span>
                                        @endforelse
                                    </td>
                                    <td><span class="badge bg-light text-dark border">{{ ucfirst($v->recovery_status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted py-4">No advance vouchers recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
