<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }} — {{ $company['name'] ?? 'JUST UDHARI' }}</title>
    <style>
        @page { margin: 20px 24px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #1F1F29; }
        table { width: 100%; border-collapse: collapse; }
        .header-bar { border-bottom: 2px solid #FF7900; padding-bottom: 8px; margin-bottom: 10px; }
        .brand { font-size: 14px; font-weight: bold; color: #9A3412; }
        .muted { color: #64748B; font-size: 8.5px; }
        .report-table thead th {
            background: #FFF3E6;
            color: #9A3412;
            font-size: 8.5px;
            text-transform: uppercase;
            padding: 6px 5px;
            border-top: 1px solid #FF7900;
            border-bottom: 1px solid #FF7900;
            text-align: left;
        }
        .report-table tbody td {
            padding: 5px;
            border-bottom: 1px solid #E2E8F0;
            vertical-align: top;
        }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <table class="header-bar">
        <tr>
            <td>
                <div class="brand">{{ $company['name'] ?? 'JUST UDHARI' }} &mdash; {{ $reportTitle }}</div>
                <div class="muted">{{ $company['address'] ?? '' }}</div>
            </td>
            <td class="text-right muted">
                Generated: {{ $generatedAt }}<br>
                Total Orders: {{ $orders->count() }}
            </td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Item Details</th>
                <th>Metal / Purity</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Gross (g)</th>
                <th class="text-right">Fine (g)</th>
                <th>Karigar</th>
                <th>Order Date</th>
                <th>Delivery Date</th>
                <th class="text-right">Total (&#8377;)</th>
                <th class="text-right">Advance (&#8377;)</th>
                <th class="text-right">Balance (&#8377;)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                @foreach ($order->items as $idx => $item)
                    <tr>
                        <td style="font-weight: bold;">{{ $order->order_no }}</td>
                        <td>{{ $order->customer?->name ?? '—' }}<br><span class="muted">{{ $order->customer?->phone ?? '' }}</span></td>
                        <td>{{ $item->item_name }}</td>
                        <td>{{ $item->metal }} {{ $item->carat && $item->carat !== '—' ? $item->carat : ($item->purity_pct . '%') }}</td>
                        <td class="text-right">{{ $item->qty }}</td>
                        <td class="text-right">{{ number_format((float) $item->gross_wt, 3) }}</td>
                        <td class="text-right">{{ number_format((float) $item->fine_wt, 3) }}</td>
                        <td>{{ $item->karigar?->name ?? '—' }}</td>
                        <td>{{ $order->order_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $order->due_date?->format('d M Y') ?? '—' }}</td>
                        <td class="text-right">{{ $idx === 0 ? '₹' . number_format((float) $order->total_amount, 2) : '—' }}</td>
                        <td class="text-right">{{ $idx === 0 ? '₹' . number_format((float) $order->paid_amount, 2) : '—' }}</td>
                        <td class="text-right">{{ $idx === 0 ? '₹' . number_format((float) $order->balance_due, 2) : '—' }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $item->status)) }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="14" style="text-align: center; padding: 18px;" class="muted">No matching orders found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
