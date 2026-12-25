@php
    $accent = $setting->header_color ?: '#FF7900';
    $cols = $enabledColumns ?? ['item_name', 'carat_purity', 'qty', 'gross_wt', 'fine_wt', 'amount'];
    $hasCol = static fn (string $k): bool => in_array($k, $cols, true);
    $shopName = $setting->shop_name ?: ($company['name'] ?? 'JUST UDHARI JEWELLERS');
    $shopAddress = $setting->shop_address ?: ($company['address'] ?? '');
    $shopPhone = $setting->shop_phone ?: ($company['phone'] ?? '');
    $shopEmail = $setting->shop_email ?? '';
    $shopGstin = $setting->shop_gstin ?: ($company['gstin'] ?? '');
    $termsList = is_array($setting->terms_conditions) ? $setting->terms_conditions : ($company['terms'] ?? []);
    $rightCols = ['qty', 'gross_wt', 'less_wt', 'net_wt', 'wastage', 'fine_wt', 'making', 'labour', 'amount'];
    $wmOpacity = number_format(max(0.01, min(1.0, ((int) ($watermarkOpacity ?? 6)) / 100)), 2, '.', '');
    $balFmt = $setting->due_balance_format ?: 'both';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $setting->receipt_title ?: 'ORDER RECEIPT' }} — {{ $order->order_no }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #1F1F29; margin: 0; padding: 0; }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .logo-box {
            display: inline-block; width: 34px; height: 34px; line-height: 34px; text-align: center;
            background: {{ $accent }}; color: #FFFFFF; font-weight: bold; font-size: 13px; border-radius: 7px;
        }
        .company-name { font-size: 15px; font-weight: bold; color: #9A3412; margin: 0; }
        .muted { color: #64748B; font-size: 8.5px; }
        .receipt-title { font-size: 15px; font-weight: bold; color: #1F1F29; letter-spacing: 0.5px; text-transform: uppercase; }
        .urgent-badge {
            display: inline-block; border: 1px solid #DC2626; color: #DC2626;
            font-size: 8px; font-weight: bold; padding: 2px 6px; border-radius: 4px; margin-top: 3px;
        }
        .orange-divider { border-top: 2px solid {{ $accent }}; margin: 10px 0 12px; }
        .info-box { border: 1px solid #EAEAEA; border-radius: 6px; padding: 8px 10px; }
        .section-lbl { font-size: 8px; font-weight: bold; color: #B45309; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 3px; }
        .items-table { margin-top: 12px; }
        .items-table thead th {
            background: #FFF3E6; color: #9A3412; font-size: 8px; font-weight: bold; text-transform: uppercase;
            padding: 6px 5px; border-top: 1px solid {{ $accent }}; border-bottom: 1px solid {{ $accent }}; text-align: left;
        }
        .items-table tbody td { padding: 5px; border-bottom: 1px solid #F1F5F9; vertical-align: top; font-size: 9px; }
        .items-table tfoot td { padding: 6px 5px; border-top: 1px solid #CBD5E1; border-bottom: 1px solid #CBD5E1; font-weight: bold; background: #FAFAFA; font-size: 9px; }
        .text-right { text-align: right; }
        .summary-grid { margin-top: 12px; }
        .summary-grid td.col-left { width: 55%; vertical-align: top; padding-right: 12px; }
        .summary-grid td.col-right { width: 45%; vertical-align: top; }
        .dashed-box { border: 1px dashed #FDBA74; border-radius: 6px; padding: 7px 10px; margin-bottom: 8px; background: #FFFBF7; }
        .solid-box { border: 1px solid #EAEAEA; border-radius: 6px; padding: 8px 10px; margin-bottom: 8px; }
        .amt-table td { padding: 4px 8px; font-size: 9.5px; }
        .amt-total-row { background: #FFF3E6; font-weight: bold; color: #9A3412; font-size: 10.5px; }
        .amt-paid { color: #16A34A; font-weight: bold; }
        .amt-due { color: #DC2626; font-weight: bold; background: #FEF2F2; }
        .footer-section { margin-top: 14px; border-top: 1px dashed #E2E8F0; padding-top: 8px; }
        .sig-line { border-top: 1px solid #CBD5E1; padding-top: 4px; text-align: center; font-weight: bold; font-size: 8.5px; color: #475569; }
        .page-footer { margin-top: 12px; border-top: 1px solid #F1F5F9; padding-top: 6px; text-align: center; font-size: 8px; color: #94A3B8; }
    </style>
</head>
<body>
    @if (! empty($watermarkDataUri))
        <div style="position: fixed; top: 36%; left: 26%; width: 48%; text-align: center; opacity: {{ $wmOpacity }}; z-index: -1;">
            <img src="{{ $watermarkDataUri }}" alt="Watermark" style="max-width: 220px; max-height: 220px;">
        </div>
    @endif
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                @if ($setting->show_shop_header)
                    <table>
                        <tr>
                            @if ($setting->show_logo)
                                <td style="width: 42px; vertical-align: middle;">
                                    @if (! empty($logoDataUri))
                                        <img src="{{ $logoDataUri }}" alt="Logo" style="max-width: 36px; max-height: 36px; border-radius: 6px;">
                                    @else
                                        <div class="logo-box">{{ strtoupper(substr($shopName, 0, 2)) }}</div>
                                    @endif
                                </td>
                            @endif
                            <td>
                                <div class="company-name">{{ $shopName }}</div>
                                @if (! empty($setting->shop_tagline))
                                    <div style="font-size: 8.5px; color: #9A3412; font-style: italic;">{{ $setting->shop_tagline }}</div>
                                @endif
                                @if ($shopAddress)<div class="muted">{{ $shopAddress }}</div>@endif
                                <div class="muted">
                                    @if ($shopPhone)Mob: {{ $shopPhone }}@endif
                                    @if ($shopEmail) &middot; {{ $shopEmail }}@endif
                                    @if ($shopGstin) &middot; GSTIN: {{ $shopGstin }}@endif
                                </div>
                            </td>
                        </tr>
                    </table>
                @endif
            </td>
            <td class="text-right" style="width: 40%;">
                <div class="receipt-title">{{ $setting->receipt_title ?: 'ORDER RECEIPT' }}</div>
                @if ($order->is_urgent && $setting->show_urgent_tag)
                    <div><span class="urgent-badge">URGENT</span></div>
                @endif
                <div class="muted" style="margin-top: 3px;">Customer Copy</div>
            </td>
        </tr>
    </table>

    <div class="orange-divider"></div>

    <table>
        <tr>
            <td style="width: 48%; padding-right: 8px; vertical-align: top;">
                <div class="info-box">
                    <div class="section-lbl">Customer</div>
                    <div style="font-size: 11px; font-weight: bold;">{{ $order->customer?->name ?? '—' }}</div>
                    <div class="muted" style="margin-top: 2px;">Mob: {{ $order->customer?->phone ?? '—' }}</div>
                </div>
            </td>
            <td style="width: 52%; vertical-align: top;">
                <div class="info-box">
                    <table>
                        <tr>
                            <td style="width: 50%; padding-bottom: 4px;">
                                <div class="muted">Order no.</div>
                                <div style="font-weight: bold;">{{ $order->order_no }}</div>
                            </td>
                            <td style="width: 50%; padding-bottom: 4px;">
                                <div class="muted">Order date</div>
                                <div style="font-weight: bold;">{{ $order->order_date?->format('d M Y') ?? '—' }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="muted">Delivery date</div>
                                <div style="font-weight: bold;">{{ $order->due_date?->format('d M Y') ?? '—' }}</div>
                            </td>
                            <td>
                                <div class="muted">Items</div>
                                <div style="font-weight: bold;">{{ $order->items->count() }} ({{ $totalQty }} pcs)</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                @foreach ($cols as $colKey)
                    @php
                        $colLabel = \App\Services\OrderSettingService::ALL_COLUMNS[$colKey]['label'] ?? $colKey;
                        $isR = in_array($colKey, $rightCols, true);
                    @endphp
                    <th class="{{ $isR ? 'text-right' : '' }}">{{ $colLabel }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    @foreach ($cols as $colKey)
                        @php $isR = in_array($colKey, $rightCols, true); @endphp
                        <td class="{{ $isR ? 'text-right' : '' }}">
                            @switch($colKey)
                                @case('item_name')
                                    <span style="font-weight: bold;">{{ $item->item_name }}</span>
                                    @break
                                @case('carat_purity')
                                    {{ $item->metal }} {{ ($item->carat && $item->carat !== '—') ? $item->carat : (number_format((float) $item->purity_pct, 2) . '%') }}
                                    @break
                                @case('qty')
                                    {{ $item->qty }}
                                    @break
                                @case('size')
                                    {{ $item->size ?: '—' }}
                                    @break
                                @case('gross_wt')
                                    {{ number_format((float) $item->gross_wt, 3) }}
                                    @break
                                @case('less_wt')
                                    {{ number_format((float) $item->less_wt, 3) }}
                                    @break
                                @case('net_wt')
                                    {{ number_format((float) $item->net_wt, 3) }}
                                    @break
                                @case('wastage')
                                    {{ number_format((float) $item->wastage_wt, 3) }}
                                    @break
                                @case('fine_wt')
                                    {{ number_format((float) $item->fine_wt, 3) }}
                                    @break
                                @case('making')
                                    &#8377;{{ number_format((float) $item->making_charges, 2) }}
                                    @break
                                @case('labour')
                                    &#8377;{{ number_format((float) $item->labour_amount, 2) }}
                                    @break
                                @case('item_remark')
                                    {{ $item->item_remark ?: '—' }}
                                    @break
                                @case('amount')
                                    &#8377;{{ number_format((float) $item->estimated_amount, 2) }}
                                    @break
                            @endswitch
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td></td>
                @foreach ($cols as $cIdx => $colKey)
                    @php $isR = in_array($colKey, $rightCols, true); @endphp
                    <td class="{{ $isR ? 'text-right' : '' }}">
                        @if ($cIdx === 0)
                            Total
                        @elseif ($colKey === 'qty')
                            {{ $totalQty }}
                        @elseif ($colKey === 'gross_wt')
                            {{ number_format($totalGross, 3) }}
                        @elseif ($colKey === 'fine_wt')
                            {{ number_format($totalFine, 3) }}
                        @elseif ($colKey === 'amount')
                            &#8377;{{ number_format($itemAmount, 2) }}
                        @endif
                    </td>
                @endforeach
            </tr>
            @if ($goldGross > 0 && $silverGross > 0)
                <tr>
                    <td colspan="{{ count($cols) + 1 }}" class="muted" style="font-weight: normal; background: #FFFBF7;">
                        Metal Breakdown &mdash; Gold: Gross {{ number_format($goldGross, 3) }} g / Fine {{ number_format($goldFine, 3) }} g
                        &nbsp;|&nbsp;
                        Silver: Gross {{ number_format($silverGross, 3) }} g / Fine {{ number_format($silverFine, 3) }} g
                    </td>
                </tr>
            @endif
        </tfoot>
    </table>

    <table class="summary-grid">
        <tr>
            <td class="col-left">
                @if ($setting->show_advance_balance)
                    <div class="dashed-box">
                        <div class="section-lbl">Amount in Words</div>
                        <div style="font-weight: bold;">{{ $amountInWords }}</div>
                    </div>

                    @if ($setting->show_advance_breakdown)
                        <div class="solid-box">
                            <div class="section-lbl">Advance Received</div>
                            <table>
                                @if ($cashAdvance > 0)
                                    <tr><td>Cash</td><td class="text-right" style="font-weight: bold;">&#8377;{{ number_format($cashAdvance, 2) }}</td></tr>
                                @endif
                                @foreach ($onlineAdvances as $oa)
                                    <tr>
                                        <td>Online &middot; {{ $oa->payment_mode ?? 'Bank' }}</td>
                                        <td class="text-right" style="font-weight: bold;">&#8377;{{ number_format((float) $oa->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                                @if ($goldAdvanceWt > 0 || $goldAdvanceAmt > 0)
                                    <tr><td>Gold advance ({{ number_format($goldAdvanceWt, 3) }} g)</td><td class="text-right" style="font-weight: bold;">&#8377;{{ number_format($goldAdvanceAmt, 2) }}</td></tr>
                                @endif
                                @if ($silverAdvanceWt > 0 || $silverAdvanceAmt > 0)
                                    <tr><td>Silver advance ({{ number_format($silverAdvanceWt, 3) }} g)</td><td class="text-right" style="font-weight: bold;">&#8377;{{ number_format($silverAdvanceAmt, 2) }}</td></tr>
                                @endif
                                @if ($cashAdvance <= 0 && $onlineAdvances->isEmpty() && $goldAdvanceWt <= 0 && $silverAdvanceWt <= 0)
                                    <tr><td colspan="2" class="muted">No advance received</td></tr>
                                @endif
                            </table>
                        </div>
                    @endif
                @endif

                @if ($setting->show_order_remark && ! empty($order->notes))
                    <div class="solid-box">
                        <div class="section-lbl">Remark</div>
                        <div>{{ $order->notes }}</div>
                    </div>
                @endif
            </td>

            <td class="col-right">
                @if ($setting->show_advance_balance)
                    <div class="solid-box" style="padding: 4px;">
                        <table class="amt-table">
                            <tr><td>Item amount</td><td class="text-right">&#8377;{{ number_format($itemAmount, 2) }}</td></tr>
                            <tr><td>Other charges</td><td class="text-right">&#8377;{{ number_format($otherCharges, 2) }}</td></tr>
                            <tr class="amt-total-row"><td>Total amount</td><td class="text-right">&#8377;{{ number_format($totalAmount, 2) }}</td></tr>
                            <tr><td>Total advance</td><td class="text-right amt-paid">&#8377;{{ number_format($paidAmount, 2) }}</td></tr>
                            @if ($setting->show_cash_due)
                                <tr class="amt-due">
                                    <td>Balance due</td>
                                    <td class="text-right">
                                        @if ($balFmt === 'metal_only')
                                            @if ($goldFine > 0) {{ number_format($goldFine, 3) }} g Gold @endif
                                            @if ($silverFine > 0) {{ number_format($silverFine, 3) }} g Silver @endif
                                            @if ($goldFine <= 0 && $silverFine <= 0) &#8377;{{ number_format($balanceDue, 2) }} @endif
                                        @elseif ($balFmt === 'rupee_only')
                                            &#8377;{{ number_format($balanceDue, 2) }}
                                        @else
                                            @if ($goldFine > 0) {{ number_format($goldFine, 3) }} g (@endif&#8377;{{ number_format($balanceDue, 2) }}@if ($goldFine > 0))@endif
                                        @endif
                                    </td>
                                </tr>
                            @endif
                            @if ($setting->show_gold_due && $goldFine > 0)
                                <tr><td class="muted">Gold weight</td><td class="text-right muted">{{ number_format($goldFine, 3) }} g</td></tr>
                            @endif
                            @if ($setting->show_silver_due && $silverFine > 0)
                                <tr><td class="muted">Silver weight</td><td class="text-right muted">{{ number_format($silverFine, 3) }} g</td></tr>
                            @endif
                        </table>
                    </div>
                @endif
            </td>
        </tr>
    </table>

    <div class="footer-section">
        @if ($setting->show_terms || $setting->show_declaration)
            <table>
                <tr>
                    <td style="width: 65%; vertical-align: top; padding-right: 12px;">
                        @if ($setting->show_terms && ! empty($termsList))
                            <div style="font-weight: bold; font-size: 8.5px; color: #475569; text-transform: uppercase;">Terms &amp; Conditions:</div>
                            <ul style="margin: 4px 0 0 14px; padding: 0; font-size: 8px; color: #64748B;">
                                @foreach ($termsList as $term)
                                    <li>{{ $term }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td style="width: 35%; vertical-align: top; text-align: right;">
                        @if ($setting->show_declaration && $setting->declaration_text)
                            <div style="font-weight: bold; font-size: 8.5px; color: #475569; text-transform: uppercase;">Declaration:</div>
                            <div class="muted" style="margin-top: 3px;">{!! nl2br(e($setting->declaration_text)) !!}</div>
                        @endif
                    </td>
                </tr>
            </table>
        @endif

        @if ($setting->show_signature_lines && ($setting->show_customer_signature || $setting->show_authorised_signature))
            <table style="margin-top: 22px;">
                <tr>
                    <td style="width: 36%; vertical-align: bottom;">
                        @if ($setting->show_customer_signature)
                            <div style="height: 34px;"></div>
                            <div class="sig-line">Customer signature</div>
                        @endif
                    </td>
                    <td style="width: 28%;"></td>
                    <td style="width: 36%; vertical-align: bottom; text-align: center;">
                        @if ($setting->show_authorised_signature)
                            <div style="height: 34px; margin-bottom: 2px;">
                                @if (! empty($signatureDataUri))
                                    <img src="{{ $signatureDataUri }}" alt="Signature" style="max-height: 32px; max-width: 120px;">
                                @endif
                            </div>
                            <div class="sig-line">
                                For {{ $shopName }}<br>
                                Authorised signature
                            </div>
                        @endif
                    </td>
                </tr>
            </table>
        @endif
    </div>

    <div class="page-footer">
        {{ $setting->footer_text ?: ($company['footer_note'] ?? 'This is a computer generated receipt') }}
        @if ($setting->thank_you_message)
            &middot; {{ $setting->thank_you_message }}
        @endif
    </div>
</body>
</html>
