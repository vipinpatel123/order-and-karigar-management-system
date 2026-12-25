@forelse ($rows as $row)
    <tr>
        <td>
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0"
                     style="width: 34px; height: 34px; background: #6366F1; font-size: 0.76rem;">
                    {{ $row['initials'] }}
                </div>
                <div>
                    <div class="fw-bold text-dark" style="font-size: 0.84rem;">{{ $row['name'] }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ $row['karigar_code'] }} &middot; {{ $row['phone'] ?? '—' }}</div>
                </div>
            </div>
        </td>
        <td class="text-center text-nowrap fw-semibold" style="font-size: 0.83rem;">
            <span class="text-dark">{{ $row['jobs_total'] }}</span> /
            <span style="color: #D97706;">{{ $row['jobs_open'] }}</span> /
            <span class="text-success">{{ $row['jobs_done'] }}</span>
        </td>
        <td class="text-center text-nowrap fw-semibold" style="font-size: 0.83rem;">
            <span class="text-dark">{{ $row['pcs_issued'] }}</span> /
            <span class="text-success">{{ $row['pcs_received'] }}</span> /
            <span class="text-danger">{{ $row['pcs_pending'] }}</span>
        </td>
        <td class="text-end text-nowrap fw-semibold text-dark" style="font-size: 0.83rem;">
            {{ number_format((float) $row['issued_cd'], 3) }} g
        </td>
        <td class="text-end text-nowrap fw-semibold text-success" style="font-size: 0.83rem;">
            {{ number_format((float) $row['received_cd'], 3) }} g
        </td>
        <td class="text-end text-nowrap fw-bold text-danger" style="font-size: 0.83rem;">
            {{ number_format((float) $row['pending_cd'], 3) }} g
        </td>
        <td class="text-end text-nowrap fw-bold" style="font-size: 0.83rem;">
            <span class="text-success">+{{ number_format((float) $row['settled_give'], 3) }}</span>
            <span class="text-muted">/</span>
            <span class="text-danger">-{{ number_format((float) $row['settled_take'], 3) }}</span>
        </td>
        <td class="text-end text-nowrap fw-bold {{ (float) $row['advance_outstanding'] > 0 ? 'text-danger' : 'text-dark' }}" style="font-size: 0.83rem;">
            &#8377;{{ number_format((float) $row['advance_outstanding'], 2) }}
        </td>
        <td class="text-end text-nowrap">
            <a href="{{ route('karigar.account-page', $row['karigar_id']) }}"
               class="btn btn-sm rounded-3 fw-semibold px-3"
               style="background: #F3E8FF; color: #6D28D9; font-size: 0.76rem;">
                Open Account
            </a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center py-5 text-muted">
            <i class="bi bi-people fs-2 d-block mb-2 text-warning"></i>
            <div class="fw-semibold text-dark">No Karigars match your filter criteria</div>
        </td>
    </tr>
@endforelse

@if (count($rows) > 0)
    <tr class="fw-bold" style="background: #FFF8F2; font-size: 0.83rem;">
        <td class="text-dark">TOTAL</td>
        <td class="text-center text-nowrap">
            <span class="text-dark">{{ $totals['jobs_total'] }}</span> /
            <span style="color: #D97706;">{{ $totals['jobs_open'] }}</span> /
            <span class="text-success">{{ $totals['jobs_done'] }}</span>
        </td>
        <td class="text-center text-nowrap">
            <span class="text-dark">{{ $totals['pcs_issued'] }}</span> /
            <span class="text-success">{{ $totals['pcs_received'] }}</span> /
            <span class="text-danger">{{ $totals['pcs_pending'] }}</span>
        </td>
        <td class="text-end text-nowrap text-dark">{{ number_format((float) $totals['issued_cd'], 3) }} g</td>
        <td class="text-end text-nowrap text-success">{{ number_format((float) $totals['received_cd'], 3) }} g</td>
        <td class="text-end text-nowrap text-danger">{{ number_format((float) $totals['pending_cd'], 3) }} g</td>
        <td class="text-end text-nowrap">
            <span class="text-success">+{{ number_format((float) $totals['settled_give'], 3) }}</span>
            <span class="text-muted">/</span>
            <span class="text-danger">-{{ number_format((float) $totals['settled_take'], 3) }}</span>
        </td>
        <td class="text-end text-nowrap text-danger">&#8377;{{ number_format((float) $totals['advance_outstanding'], 2) }}</td>
        <td></td>
    </tr>
@endif
