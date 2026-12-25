@forelse ($jobs as $job)
    @php
        $firstItem = $job->items->first();
        $itemCount = $job->items->count();
        $firstImg = $job->attachments->firstWhere('attachment_type', 'image');

        $issuedPcs = (int) $job->assigned_qty;
        $recPcs = (int) $job->received_qty;
        $pendPcs = max(0, $issuedPcs - $recPcs);

        $netWt = (float) $job->items->sum('net_wt');
        $fineWt = (float) $job->items->sum('fine_wt');
        $cdPurity = (float) ($firstItem?->cd_purity ?: 99.50);
        $issuedCd = (float) $job->items->sum(function ($it) {
            if ((float) $it->cd_wt > 0) {
                return (float) $it->cd_wt;
            }
            $cp = (float) ($it->cd_purity ?: 99.5);

            return $cp > 0 ? round(((float) $it->fine_wt * 100) / $cp, 3) : (float) $it->fine_wt;
        });

        $rcvFine = (float) $job->workReceipts->sum('fine_wt')
            + (float) $job->workReceipts->sum('unused_metal_fine')
            + (float) $job->workReceipts->sum('scrap_fine');
        $remFine = max(0.0, round($fineWt - $rcvFine, 3));
        $remCd = $cdPurity > 0 ? round(($remFine * 100) / $cdPurity, 3) : $remFine;

        $isClosed = $job->status === 'completed' || $job->gold_settled;
        $isOrderLinked = $job->items->contains(fn ($it) => ! empty($it->customer_order_item_id)) || ! empty($job->customer_order_id);

        $karigarName = $job->karigar?->name ?? 'Karigar';
        $words = preg_split('/\s+/', trim($karigarName)) ?: ['K'];
        $initials = strtoupper(substr($words[0], 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0], 1, 1)));

        $receiveItem = $job->items->first(fn ($it) => $it->remainingReceiveQty() > 0);
        $purchaseItem = $job->items->first(fn ($it) => $it->remainingPurchaseQty() > 0);
        $sellItem = $job->items->first(fn ($it) => $it->availableForSaleQty() > 0);
    @endphp
    <tr>
        <td><input type="checkbox" class="form-check-input kj-row-check" value="{{ $job->id }}"></td>

        <td class="text-nowrap">
            <button type="button"
                    class="btn btn-link p-0 fw-bold text-decoration-none kj-action-view d-block"
                    data-job-id="{{ $job->id }}"
                    style="color: #FF7900; font-size: 0.82rem;">
                {{ $job->job_no }}
            </button>
            @if ($isOrderLinked)
                <span class="badge rounded-2 mt-1" style="background: #FFF4EB; color: #D97706; border: 1px solid #FDE68A; font-size: 0.64rem;">Order</span>
            @else
                <span class="badge rounded-2 mt-1" style="background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE; font-size: 0.64rem;">Direct</span>
            @endif
        </td>

        <td class="text-nowrap">
            <div class="fw-semibold text-dark" style="font-size: 0.81rem;">{{ $job->issue_date?->format('d M Y') ?? '—' }}</div>
            <div class="text-muted" style="font-size: 0.71rem;">{{ $job->created_at?->format('h:i A') ?? '' }}</div>
        </td>

        <td>
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                     style="width: 34px; height: 34px; background: #EDE9FE; color: #6D28D9; font-size: 0.76rem;">
                    {{ $initials }}
                </div>
                <div>
                    <div class="fw-semibold text-dark" style="font-size: 0.82rem;">{{ $karigarName }}</div>
                    <div class="text-muted" style="font-size: 0.71rem;">{{ $job->karigar?->phone ?? '—' }}</div>
                </div>
            </div>
        </td>

        <td>
            <div class="d-flex align-items-center gap-2 kj-action-view-items" data-job-id="{{ $job->id }}" style="cursor: pointer;">
                @if ($firstImg)
                    <img src="{{ $firstImg->url }}" alt="Item" class="rounded border" style="width: 34px; height: 34px; object-fit: cover;">
                @else
                    <img src="{{ asset('images/order-demos/gold-ring.svg') }}" alt="Item" class="rounded border p-1 bg-light" style="width: 34px; height: 34px;">
                @endif
                <div>
                    <div class="fw-semibold text-dark" style="font-size: 0.82rem;">
                        {{ $firstItem?->item_name ?? 'Gold Jewellery' }}
                        @if ($itemCount > 1)
                            <span class="badge bg-light text-dark border ms-1" style="font-size: 0.66rem;">+{{ $itemCount - 1 }}</span>
                        @endif
                    </div>
                    <div class="text-muted" style="font-size: 0.71rem;">
                        {{ $firstItem?->carat ?? $firstItem?->metal ?? '22K' }} &middot; {{ number_format((float) ($firstItem?->purity_pct ?? 91.67), 2) }}%
                    </div>
                </div>
            </div>
        </td>

        <td class="text-center text-nowrap fw-semibold" style="font-size: 0.82rem;">
            <span class="text-dark">{{ $issuedPcs }}</span> /
            <span class="text-success">{{ $recPcs }}</span> /
            <span class="text-danger">{{ $pendPcs }}</span>
        </td>

        <td class="text-end text-nowrap fw-semibold text-dark" style="font-size: 0.82rem;">
            {{ number_format($netWt, 3) }} g
        </td>

        <td class="text-end text-nowrap fw-semibold text-dark" style="font-size: 0.82rem;">
            {{ number_format($fineWt, 3) }} g
        </td>

        <td class="text-end text-nowrap text-dark" style="font-size: 0.82rem;">
            {{ number_format($cdPurity, 2) }}%
        </td>

        <td class="text-end text-nowrap fw-bold" style="color: #D97706; font-size: 0.82rem;">
            {{ number_format($issuedCd, 3) }} g
        </td>

        <td class="text-end text-nowrap">
            @if ($isClosed)
                <span class="text-muted fw-semibold">-</span>
            @else
                <div class="fw-bold text-danger" style="font-size: 0.82rem;">{{ number_format($remCd, 3) }} g CD</div>
                <div class="text-muted" style="font-size: 0.71rem;">({{ number_format($remFine, 3) }} g fine)</div>
            @endif
        </td>

        <td class="text-center text-nowrap">
            @if ($isClosed)
                <span class="badge rounded-pill px-3 py-1" style="background: #DCFCE7; color: #15803D; font-size: 0.73rem; font-weight: 600;">
                    <i class="bi bi-check-circle-fill me-1"></i> Closed
                </span>
            @else
                <span class="badge rounded-pill px-3 py-1" style="background: #F3E8FF; color: #6D28D9; font-size: 0.73rem; font-weight: 600;">
                    <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#7C3AED;margin-right:4px;"></span>
                    Open
                </span>
            @endif
        </td>

        <td class="text-end text-nowrap">
            <div class="ju-row-action-dropdown d-inline-block position-relative">
                <button type="button"
                        class="btn btn-sm erp-three-dot-btn kj-three-dot-btn"
                        data-job-id="{{ $job->id }}"
                        aria-expanded="false"
                        aria-label="Job Actions">
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end erp-action-dropdown shadow border-0 p-1">
                    <button type="button" class="dropdown-item rounded-2 kj-action-view" data-job-id="{{ $job->id }}">
                        <i class="bi bi-eye me-2 text-primary"></i> View Details
                    </button>
                    @if ($job->status === 'karigar_work')
                        <button type="button" class="dropdown-item rounded-2 kj-action-edit" data-job-id="{{ $job->id }}">
                            <i class="bi bi-pencil-square me-2 text-warning"></i> Edit Job
                        </button>
                    @endif
                    @if ($receiveItem && $job->remainingQty() > 0)
                        <button type="button" class="dropdown-item rounded-2 kj-action-receive" data-job-id="{{ $job->id }}">
                            <i class="bi bi-box-arrow-in-down me-2 text-success"></i> Receive Work
                        </button>
                    @endif
                    @if ($job->received_qty > 0)
                        <button type="button" class="dropdown-item rounded-2 kj-action-gold-settle" data-job-id="{{ $job->id }}">
                            <i class="bi bi-coin me-2 text-warning"></i> Gold Settlement
                        </button>
                        <button type="button" class="dropdown-item rounded-2 kj-action-labour-settle" data-job-id="{{ $job->id }}">
                            <i class="bi bi-cash-coin me-2 text-success"></i> Labour Settlement
                        </button>
                    @endif
                    <button type="button" class="dropdown-item rounded-2 kj-action-voucher" data-karigar-id="{{ $job->karigar_id }}" data-job-id="{{ $job->id }}">
                        <i class="bi bi-wallet2 me-2 text-primary"></i> Advance Voucher
                    </button>
                    @if ($purchaseItem)
                        <a href="{{ route('purchases.create', [
                            'karigar_job_id' => $job->id,
                            'karigar_job_item_id' => $purchaseItem->id,
                            'karigar_job_no' => $job->job_no,
                            'karigar_id' => $job->karigar_id,
                            'karigar_name' => $job->karigar?->name,
                            'item_name' => $purchaseItem->item_name,
                            'metal' => $purchaseItem->metal,
                            'purity' => $purchaseItem->purity,
                            'qty' => $purchaseItem->remainingPurchaseQty(),
                            'received_wt' => $purchaseItem->net_wt,
                            'making_charges' => $purchaseItem->making_charges,
                            'redirect_back' => route('karigar.index'),
                        ]) }}" class="dropdown-item rounded-2">
                            <i class="bi bi-bag-check me-2 text-warning"></i> Purchase Bill
                        </a>
                    @endif
                    @if ($sellItem)
                        <a href="{{ route('sales.create', [
                            'karigar_job_id' => $job->id,
                            'karigar_job_item_id' => $sellItem->id,
                            'karigar_job_no' => $job->job_no,
                            'item_name' => $sellItem->item_name,
                            'metal' => $sellItem->metal,
                            'purity' => $sellItem->purity,
                            'qty' => $sellItem->availableForSaleQty(),
                            'net_wt' => $sellItem->net_wt,
                            'redirect_back' => route('karigar.index'),
                        ]) }}" class="dropdown-item rounded-2">
                            <i class="bi bi-receipt me-2 text-primary"></i> Sell Bill
                        </a>
                    @endif
                    <a href="{{ route('karigar.jobs.print', $job) }}" target="_blank" class="dropdown-item rounded-2">
                        <i class="bi bi-printer me-2 text-secondary"></i> Print Job Slip
                    </a>
                    @if ($job->purchased_qty == 0 && $job->sold_qty == 0)
                        <div class="dropdown-divider my-1"></div>
                        <button type="button" class="dropdown-item rounded-2 text-danger kj-action-delete" data-job-id="{{ $job->id }}" data-job-no="{{ $job->job_no }}">
                            <i class="bi bi-trash me-2"></i> Delete Job
                        </button>
                    @endif
                </div>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="13" class="text-center py-5 text-muted">
            <i class="bi bi-briefcase fs-2 d-block mb-2 text-warning"></i>
            <div class="fw-semibold text-dark">No Karigar work jobs found</div>
            <div class="small">Adjust your filters or click <strong>+ Issue Work</strong> to assign a new job.</div>
        </td>
    </tr>
@endforelse
