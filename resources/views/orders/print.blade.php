<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order {{ $order->order_no }} — JUST UDHARI</title>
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
                <div class="fw-bold" style="color: #F25C05;">JUST UDHARI</div>
                <div class="text-muted small">Customer Order Slip</div>
            </div>
        </div>
        <div class="text-end">
            <div class="fw-bold fs-6">{{ $order->order_no }} @if($order->is_urgent)<span class="badge bg-danger ms-1">URGENT</span>@endif</div>
            <div class="small text-muted">Order Date: {{ $order->order_date?->format('d M Y') }} &middot; Delivery: {{ $order->due_date?->format('d M Y') ?? '—' }}</div>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-dark mt-1 no-print">Print</button>
        </div>
    </div>

    <div class="mb-3 small">
        <strong>Customer:</strong> {{ $order->customer->name }} ({{ $order->customer->phone }})
        @if($order->notes)
            <div class="text-muted"><strong>Remark:</strong> {{ $order->notes }}</div>
        @endif
    </div>

    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>Item</th>
                <th>Metal / Carat</th>
                <th>Qty</th>
                <th>Gross (g)</th>
                <th>Less (g)</th>
                <th>Net (g)</th>
                <th>Fine (g)</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td>{{ $item->metal }} {{ $item->carat }} ({{ $item->purity_pct }}%)</td>
                    <td>{{ $item->qty }}</td>
                    <td>{{ $item->gross_wt }}</td>
                    <td>{{ $item->less_wt }}</td>
                    <td>{{ $item->net_wt }}</td>
                    <td>{{ $item->fine_wt }}</td>
                    <td>&#8377;{{ number_format((float) $item->estimated_amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="row justify-content-end small">
        <div class="col-md-4">
            <table class="table table-sm table-borderless">
                <tr><td>Total Estimate:</td><td class="text-end fw-bold">&#8377;{{ number_format((float) $order->total_amount, 2) }}</td></tr>
                <tr><td>Paid Advance:</td><td class="text-end text-success fw-bold">&#8377;{{ number_format((float) $order->paid_amount, 2) }}</td></tr>
                <tr><td>Balance Due:</td><td class="text-end text-danger fw-bold">&#8377;{{ number_format((float) $order->balance_due, 2) }}</td></tr>
            </table>
        </div>
    </div>
</body>
</html>
