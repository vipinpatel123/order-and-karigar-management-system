@php
    $cols = $enabledColumns ?? ['item_name', 'carat_purity', 'qty', 'gross_wt', 'fine_wt', 'amount'];
    $hasCol = static fn (string $k): bool => in_array($k, $cols, true);
    $shopName = $setting->shop_name ?: ($company['name'] ?? 'JUST UDHARI');
    $shopAddress = $setting->shop_address ?: ($company['address'] ?? '');
    $shopPhone = $setting->shop_phone ?: ($company['phone'] ?? '');
    $termsList = is_array($setting->terms_conditions) ? $setting->terms_conditions : ($company['terms'] ?? []);
    $balFmt = $setting->due_balance_format ?: 'both';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $setting->receipt_title ?: 'ORDER RECEIPT' }} — {{ $order->order_no }}</title>
    <style>
        @page { margin: 8px 10px; }
        body { font-family: "DejaVu Sans Mono", "DejaVu Sans", monospace; font-size: 8px; color: #111827; margin: 0; padding: 0; }
        table { width: 100%; border-collapse: collapse; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .dash { border-top: 1px dashed #6B7280; margin: 5px 0; }
        .dot-line { border-top: 1px dotted #D1D5DB; margin: 3px 0; }
        .urgent-box { display: inline-block; border: 1px solid #111827; padding: 0 4px; font-size: 7.5px; font-weight: bold; margin-left: 4px; }
        th { border-bottom: 1px dashed #6B7280; padding: 3px 0; font-size: 8px; text-align: left; }
        td { padding: 2px 0; vertical-align: top; }
        .sub-meta { font-size: 7px; color: #374151; padding-left: 10px; }
    </style>
</head>
<body>
    @if ($setting->show_shop_header)
        <div class="center">
            <div class="bold" style="font-size: 10.5px;">{{ $shopName }}</div>
            @if ($setting->shop_tagline)<div style="font-size: 7.2px;">{{ $setting->shop_tagline }}</div>@endif
            @if ($shopAddress)<div style="font-size: 7.5px;">{{ $shopAddress }}</div>@endif
            @if ($shopPhone)<div style="font-size: 7.5px;">Ph {{ $shopPhone }}</div>@endif
        </div>
        <div class="dash"></div>
    @endif

    <div class="center bold" style="font-size: 9px; letter-spacing: 0.4px;">
        {{ strtoupper($setting->receipt_title ?: 'ORDER RECEIPT') }}
        @if ($order->is_urgent && $setting->show_urgent_tag)
            <span class="urgent-box">URGENT</span>
        @endif
    </div>
    <div class="dash"></div>

    <table style="font-size: 7.6px;">
        <tr>
            <td>No: <strong>{{ $order->order_no }}</strong></td>
            <td class="right">Date: <strong>{{ $order->order_date?->format('d M Y') }}</strong></td>
        </tr>
        <tr>
            <td colspan="2">Name: <strong>{{ $order->customer?->name }}</strong></td>
        </tr>
        <tr>
            <td>Mob: <strong>{{ $order->customer?->phone }}</strong></td>
            <td class="right">@if($order->due_date)Due: <strong>{{ $order->due_date->format('d M Y') }}</strong>@endif</td>
        </tr>
    </table>

    <div class="dash"></div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                @if ($hasCol('amount'))
                    <th class="right">Amount</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $idx => $item)
                @php
                    $parts = [];
                    if ($hasCol('carat_purity')) {
                        $isSilver = strcasecmp((string) $item->metal, 'Silver') === 0;
                        $parts[] = ($isSilver || empty($item->carat) || $item->carat === '—')
                            ? (number_format((float) $item->purity_pct, 2) . '%')
                            : $item->carat;
                    }
                    if ($hasCol('qty')) $parts[] = 'Qty ' . $item->qty;
                    if ($hasCol('size') && ! empty($item->size)) $parts[] = 'Sz ' . $item->size;
                    if ($hasCol('gross_wt')) $parts[] = 'Gr ' . number_format((float) $item->gross_wt, 3);
                    if ($hasCol('less_wt') && (float) $item->less_wt > 0) $parts[] = 'Less ' . number_format((float) $item->less_wt, 3);
                    if ($hasCol('net_wt')) $parts[] = 'Net ' . number_format((float) $item->net_wt, 3);
                    if ($hasCol('wastage') && (float) $item->wastage_wt > 0) $parts[] = 'Wst ' . number_format((float) $item->wastage_wt, 3);
                    if ($hasCol('fine_wt')) $parts[] = 'Fine ' . number_format((float) $item->fine_wt, 3);
                    if ($hasCol('making') && (float) $item->making_charges > 0) $parts[] = 'Mk ₹' . number_format((float) $item->making_charges, 0);
                    if ($hasCol('labour') && (float) $item->labour_amount > 0) $parts[] = 'Lab ₹' . number_format((float) $item->labour_amount, 0);
                @endphp
                <tr>
                    <td class="bold">{{ $idx + 1 }}. {{ $hasCol('item_name') ? $item->item_name : 'Item' }}</td>
                    @if ($hasCol('amount'))
                        <td class="right bold">&#8377;{{ number_format((float) $item->estimated_amount, 0) }}</td>
                    @endif
                </tr>
                @if (! empty($parts))
                    <tr>
                        <td colspan="2" class="sub-meta">{{ implode(' · ', $parts) }}</td>
                    </tr>
                @endif
                @if ($hasCol('item_remark') && ! empty($item->item_remark))
                    <tr>
                        <td colspan="2" class="sub-meta">Note: {{ $item->item_remark }}</td>
                    </tr>
                @endif
                @if (! $loop->last)
                    <tr><td colspan="2"><div class="dot-line"></div></td></tr>
                @endif
            @endforeach
        </tbody>
    </table>

    @if ($setting->show_advance_balance)
        <div class="dash"></div>
        <table>
            <tr>
                <td class="bold" style="font-size: 8.5px;">Total</td>
                <td class="right bold" style="font-size: 8.5px;">&#8377;{{ number_format($totalAmount, 0) }}</td>
            </tr>
            @if ($setting->show_advance_breakdown)
                @if ($cashAdvance > 0)
                    <tr><td style="padding-left: 10px;">Cash</td><td class="right">&#8377;{{ number_format($cashAdvance, 0) }}</td></tr>
                @endif
                @foreach ($onlineAdvances as $oa)
                    <tr><td style="padding-left: 10px;">Online &middot; {{ $oa->payment_mode ?? 'Bank' }}</td><td class="right">&#8377;{{ number_format((float) $oa->amount, 0) }}</td></tr>
                @endforeach
                @if ($goldAdvanceWt > 0 || $goldAdvanceAmt > 0)
                    <tr><td style="padding-left: 10px;">Gold advance</td><td class="right">&#8377;{{ number_format($goldAdvanceAmt, 0) }}</td></tr>
                @endif
                @if ($silverAdvanceWt > 0 || $silverAdvanceAmt > 0)
                    <tr><td style="padding-left: 10px;">Silver advance</td><td class="right">&#8377;{{ number_format($silverAdvanceAmt, 0) }}</td></tr>
                @endif
            @endif
            <tr>
                <td class="bold">Advance</td>
                <td class="right bold">&#8377;{{ number_format($paidAmount, 0) }}</td>
            </tr>
            @if ($setting->show_cash_due)
                <tr>
                    <td class="bold" style="font-size: 8.5px;">Balance</td>
                    <td class="right bold" style="font-size: 8.5px;">
                        @if ($balFmt === 'metal_only')
                            @if ($goldFine > 0) {{ number_format($goldFine, 3) }} g Gold @endif
                            @if ($silverFine > 0) {{ number_format($silverFine, 3) }} g Silver @endif
                            @if ($goldFine <= 0 && $silverFine <= 0) &#8377;{{ number_format($balanceDue, 0) }} @endif
                        @elseif ($balFmt === 'rupee_only')
                            &#8377;{{ number_format($balanceDue, 0) }}
                        @else
                            @if ($goldFine > 0) {{ number_format($goldFine, 3) }} g (@endif&#8377;{{ number_format($balanceDue, 0) }}@if ($goldFine > 0))@endif
                        @endif
                    </td>
                </tr>
            @endif
        </table>
    @endif

    @if ($setting->show_order_remark && ! empty($order->notes))
        <div class="dash"></div>
        <div style="font-size: 7.2px;">Remark: {{ $order->notes }}</div>
    @endif

    @if ($setting->show_terms && ! empty($termsList))
        <div style="font-size: 7px; margin-top: 4px;">Terms: {{ implode(' ', array_slice($termsList, 0, 2)) }}</div>
    @endif

    @if ($setting->show_declaration && ! empty($setting->declaration_text))
        <div style="font-size: 6.8px; color: #4B5563; margin-top: 2px;">{{ $setting->declaration_text }}</div>
    @endif

    @if ($setting->show_signature_lines && ($setting->show_customer_signature || $setting->show_authorised_signature))
        <div style="margin-top: 12px; font-size: 7.5px;">Sign: _______________________</div>
    @endif

    <div class="center bold" style="font-size: 7.5px; margin-top: 8px;">
        Thank you &middot; {{ $setting->thank_you_message ?: 'Visit again' }}
    </div>
</body>
</html>
