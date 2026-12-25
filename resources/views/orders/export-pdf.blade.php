<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Orders Report — JUST UDHARI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: system-ui, sans-serif; font-size: 13px; color: #1F1F29; }
        .ju-box { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 7px; background: #F25C05; color: #fff; font-weight: 700; font-size: 12px; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="ju-box">JU</span>
            <div>
                <div class="fw-bold" style="color: #F25C05; letter-spacing: 0.04em;">JUST UDHARI</div>
                <div class="text-muted small">Customer Order Management Report</div>
            </div>
        </div>
        <div class="text-end small text-muted">
            <div>Generated: {{ $generatedAt }}</div>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-dark mt-1 no-print">Print / Save as PDF</button>
        </div>
    </div>

    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>Order No</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Item</th>
                <th>Purity</th>
                <th>Qty</th>
                <th>Wt (g)</th>
                <th>Karigar / Job</th>
                <th>Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                @foreach ($order->items as $item)
                    <tr>
                        <td class="fw-semibold">{{ $order->order_no }}</td>
                        <td>{{ $order->order_date?->format('d M Y') }}</td>
                        <td>{{ $order->customer->name }}<br><small class="text-muted">{{ $order->customer->phone }}</small></td>
                        <td>{{ $item->item_name }}</td>
                        <td>{{ $item->purity }}</td>
                        <td>{{ $item->qty }}</td>
                        <td>{{ number_format((float) ($item->received_wt > 0 ? $item->received_wt : $item->expected_wt), 3) }}</td>
                        <td>{{ $item->karigar?->name ?? '—' }}<br><small class="text-muted">{{ $item->karigar_job_no ?? '' }}</small></td>
                        <td>&#8377;{{ number_format((float) $item->estimated_amount, 2) }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $item->status)) }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="10" class="text-center py-4 text-muted">No matching orders found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
