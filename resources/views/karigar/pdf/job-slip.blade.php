<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Karigar Job Slip - {{ $job->job_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f1f29; margin: 20px; }
        .header { border-bottom: 2px solid #FF7900; padding-bottom: 10px; margin-bottom: 14px; display: flex; justify-content: space-between; }
        .shop-name { font-size: 18px; font-weight: bold; color: #FF7900; }
        .badge-urgent { background: #dc2626; color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        th { background: #FFF4EB; color: #1f1f29; font-weight: bold; }
        .text-right { text-align: right; }
        .box { border: 1px solid #e5e7eb; padding: 8px 10px; border-radius: 6px; margin-bottom: 10px; }
        .sign-row { margin-top: 35px; width: 100%; }
        .sign-row td { border: none; width: 50%; padding-top: 25px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="shop-name">{{ $settings->shop_name ?: 'JUST UDHARI JEWELLERY ERP' }}</div>
            <div>{{ $settings->shop_address ?? '' }} @if($settings->shop_phone) &middot; Ph: {{ $settings->shop_phone }} @endif</div>
        </div>
        <div style="text-align:right;">
            <strong style="font-size:14px;">KARIGAR JOB SLIP</strong><br>
            Job No: <strong>{{ $job->job_no }}</strong>
            @if ($job->is_urgent) <span class="badge-urgent">URGENT</span> @endif
        </div>
    </div>

    <div class="box">
        <strong>Karigar:</strong> {{ $job->karigar?->name ?? '—' }} ({{ $job->karigar?->phone ?? '—' }}) &nbsp;|&nbsp;
        <strong>Issue Date:</strong> {{ $job->issue_date?->format('d M Y') ?? '—' }} &nbsp;|&nbsp;
        <strong>Expected Date:</strong> {{ $job->expected_completion_date?->format('d M Y') ?? '—' }} &nbsp;|&nbsp;
        <strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $job->status)) }}
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Item Name</th>
                <th>Metal / Purity</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Gross (g)</th>
                <th class="text-right">Net (g)</th>
                <th class="text-right">Fine (g)</th>
                <th class="text-right">Amount (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($job->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->item_name }} @if($item->size) ({{ $item->size }}) @endif</td>
                    <td>{{ $item->metal }} {{ $item->carat ?? '' }} ({{ number_format((float)$item->purity_pct, 2) }}%)</td>
                    <td class="text-right">{{ $item->qty }}</td>
                    <td class="text-right">{{ number_format((float)$item->gross_wt, 3) }}</td>
                    <td class="text-right">{{ number_format((float)$item->net_wt, 3) }}</td>
                    <td class="text-right">{{ number_format((float)$item->fine_wt, 3) }}</td>
                    <td class="text-right">&#8377;{{ number_format((float)$item->item_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="box" style="margin-top: 12px;">
        <strong>Total Estimated:</strong> &#8377;{{ number_format((float)$job->total_amount, 2) }} &nbsp;|&nbsp;
        <strong>Cash Adv:</strong> &#8377;{{ number_format((float)$job->cash_advance, 2) }} &nbsp;|&nbsp;
        <strong>Online Adv:</strong> &#8377;{{ number_format((float)$job->online_advance, 2) }} &nbsp;|&nbsp;
        <strong>Gold Adv:</strong> {{ number_format((float)$job->gold_advance_gm, 3) }} g &nbsp;|&nbsp;
        <strong>Silver Adv:</strong> {{ number_format((float)$job->silver_advance_gm, 3) }} g
    </div>

    @if ($job->remarks)
        <div class="box"><strong>Remarks:</strong> {{ $job->remarks }}</div>
    @endif

    <table class="sign-row">
        <tr>
            <td>___________________________<br>Karigar Signature</td>
            <td class="text-right">___________________________<br>Authorised Signature</td>
        </tr>
    </table>
</body>
</html>
