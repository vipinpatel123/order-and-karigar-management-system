@forelse ($vouchers as $v)
    @php
        $isEmergency = $v->voucher_type === 'emergency_fund';
        $isCleared = (float) $v->outstanding_amount <= 0.001 || $v->recovery_status === 'recovered';
    @endphp
    <tr>
        <td class="text-nowrap fw-bold" style="color: #FF7900; font-size: 0.84rem;">
            {{ $v->voucher_no }}
        </td>
        <td class="text-nowrap">
            <div class="fw-semibold text-dark" style="font-size: 0.82rem;">{{ $v->voucher_date?->format('d M Y') ?? '—' }}</div>
            <div class="text-muted" style="font-size: 0.71rem;">{{ $v->created_at?->format('h:i A') ?? '' }}</div>
        </td>
        <td class="fw-bold text-dark" style="font-size: 0.83rem;">
            {{ $v->karigar?->name ?? '—' }}
        </td>
        <td class="text-nowrap text-muted" style="font-size: 0.82rem;">
            {{ $v->job?->job_no ?? 'Karigar A/c' }}
        </td>
        <td class="text-nowrap">
            @if ($isEmergency)
                <span class="badge rounded-pill px-3 py-1" style="background: #FFF4EB; color: #D97706; font-size: 0.74rem; font-weight: 600;">
                    Emergency Fund
                </span>
            @else
                <span class="badge rounded-pill px-3 py-1" style="background: #EDE9FE; color: #6D28D9; font-size: 0.74rem; font-weight: 600;">
                    Regular Advance
                </span>
            @endif
        </td>
        <td class="text-nowrap" style="font-size: 0.81rem;">
            <span class="fw-bold text-dark">{{ strtoupper($v->payment_mode ?? 'CASH') }}</span>
            @if ($v->payment_reference)
                <div class="text-muted" style="font-size: 0.71rem;">{{ $v->payment_reference }}</div>
            @endif
        </td>
        <td style="min-width: 220px;">
            <div class="text-dark" style="font-size: 0.82rem;">{{ $v->narration }}</div>
            @foreach ($v->recoveries as $rec)
                <div class="mt-1 px-2 py-1 rounded-2 small" style="background: #ECFDF5; color: #15803D; font-size: 0.74rem;">
                    <strong>{{ $rec->recovery_no ?? ('KAR-'.str_pad((string)$rec->id, 4, '0', STR_PAD_LEFT)) }}:</strong>
                    &#8377;{{ number_format((float) $rec->amount, 2) }}
                    ({{ $rec->recovery_method === 'labour_deduction' ? 'Labour Ded' : 'Direct Repay' }}, {{ $rec->recovery_date?->format('d M') }})
                </div>
            @endforeach
        </td>
        <td class="text-end text-nowrap fw-bold text-dark" style="font-size: 0.83rem;">
            &#8377;{{ number_format((float) $v->amount, 2) }}
        </td>
        <td class="text-end text-nowrap fw-bold text-success" style="font-size: 0.83rem;">
            &#8377;{{ number_format((float) $v->recovered_amount, 2) }}
        </td>
        <td class="text-end text-nowrap fw-bold {{ $isCleared ? 'text-dark' : 'text-danger' }}" style="font-size: 0.83rem;">
            &#8377;{{ number_format((float) $v->outstanding_amount, 2) }}
        </td>
        <td class="text-end text-nowrap">
            @if ($isCleared)
                <span class="badge rounded-pill px-3 py-1" style="background: #DCFCE7; color: #15803D; font-size: 0.74rem; font-weight: 600;">
                    Cleared
                </span>
            @else
                <button type="button"
                        class="btn btn-sm rounded-pill px-3 fw-semibold ae-open-recover-btn"
                        data-voucher-id="{{ $v->id }}"
                        data-voucher-no="{{ $v->voucher_no }}"
                        data-karigar-id="{{ $v->karigar_id }}"
                        data-karigar-name="{{ $v->karigar?->name ?? '—' }}"
                        data-amount="{{ number_format((float) $v->amount, 2, '.', '') }}"
                        data-recovered="{{ number_format((float) $v->recovered_amount, 2, '.', '') }}"
                        data-outstanding="{{ number_format((float) $v->outstanding_amount, 2, '.', '') }}"
                        style="background: #FFF4EB; color: #D97706; border: 1px solid #FDE68A; font-size: 0.76rem;">
                    Recover
                </button>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="11" class="text-center py-5 text-muted">
            <i class="bi bi-wallet2 fs-2 d-block mb-2 text-warning"></i>
            <div class="fw-semibold text-dark">No advance or emergency vouchers found</div>
            <div class="small">Click <strong>+ Issue Advance / Emergency</strong> to create a voucher.</div>
        </td>
    </tr>
@endforelse
