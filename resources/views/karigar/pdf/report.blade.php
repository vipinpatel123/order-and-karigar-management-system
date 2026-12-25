<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Karigar Management Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f1f29; margin: 16px; }
        h2 { color: #FF7900; margin: 0 0 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 5px 6px; text-align: left; }
        th { background: #FFF4EB; font-weight: bold; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <h2>{{ $settings->shop_name ?: 'JUST UDHARI JEWELLERY ERP' }} — Karigar Jobs Report</h2>
    <div>Generated: {{ date('d M Y H:i') }} &middot; Total Jobs: {{ count($jobs) }}</div>
    <table>
        <thead>
            <tr>
                <th>Job ID</th>
                <th>Karigar</th>
                <th>Items</th>
                <th>Metal</th>
                <th class="text-right">Qty (Asg/Rcv/Pur/Sold)</th>
                <th class="text-right">Issued Wt (g)</th>
                <th>Issue Date</th>
                <th>Expected Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($jobs as $job)
                <tr>
                    <td>{{ $job->job_no }} {{ $job->is_urgent ? '[URGENT]' : '' }}</td>
                    <td>{{ $job->karigar?->name ?? '—' }} ({{ $job->karigar?->phone ?? '' }})</td>
                    <td>{{ $job->items->pluck('item_name')->implode(', ') ?: '—' }}</td>
                    <td>{{ $job->items->pluck('metal')->unique()->implode(', ') ?: '—' }}</td>
                    <td class="text-right">{{ $job->assigned_qty }} / {{ $job->received_qty }} / {{ $job->purchased_qty }} / {{ $job->sold_qty }}</td>
                    <td class="text-right">{{ number_format((float)$job->issued_wt, 3) }}</td>
                    <td>{{ $job->issue_date?->format('d M Y') ?? '—' }}</td>
                    <td>{{ $job->expected_completion_date?->format('d M Y') ?? '—' }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $job->status)) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
