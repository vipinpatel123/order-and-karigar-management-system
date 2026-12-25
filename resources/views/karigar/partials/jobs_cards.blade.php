@forelse ($jobs as $job)
    @php
        $firstItem = $job->items->first();
        $isClosed = $job->status === 'completed' || $job->gold_settled;
        $netWt = (float) $job->items->sum('net_wt');
        $fineWt = (float) $job->items->sum('fine_wt');
        $issuedCd = (float) $job->items->sum(fn ($it) => (float) ($it->cd_wt ?: $it->fine_wt));
    @endphp
    <div class="col-12 col-md-6 col-xl-4">
        <div class="border rounded-4 p-3 h-100 bg-white shadow-sm">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <button type="button" class="btn btn-link p-0 fw-bold text-decoration-none kj-action-view" data-job-id="{{ $job->id }}" style="color:#FF7900;">
                        {{ $job->job_no }}
                    </button>
                    <div class="text-muted small">{{ $job->karigar?->name ?? '—' }} &middot; {{ $job->karigar?->phone ?? '' }}</div>
                </div>
                <span class="badge rounded-pill px-2 py-1" style="background: {{ $isClosed ? '#DCFCE7' : '#F3E8FF' }}; color: {{ $isClosed ? '#15803D' : '#6D28D9' }};">
                    {{ $isClosed ? 'Closed' : 'Open' }}
                </span>
            </div>
            <div class="small text-dark fw-semibold mb-2">{{ $firstItem?->item_name ?? 'Gold Jewellery' }}</div>
            <div class="d-flex justify-content-between small text-muted border-top pt-2">
                <span>PCS: <strong>{{ $job->assigned_qty }}/{{ $job->received_qty }}/{{ max(0, $job->assigned_qty - $job->received_qty) }}</strong></span>
                <span>Net: <strong>{{ number_format($netWt, 3) }}g</strong></span>
                <span>CD: <strong style="color:#D97706;">{{ number_format($issuedCd, 3) }}g</strong></span>
            </div>
        </div>
    </div>
@empty
    <div class="col-12 text-center py-5 text-muted">No Karigar work jobs found.</div>
@endforelse
