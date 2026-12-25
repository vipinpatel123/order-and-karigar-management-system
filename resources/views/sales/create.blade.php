@extends('layouts.app')

@section('title', 'Sell Billing')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Sell Billing</h1>
            <p class="text-muted small mb-0">Invoice No: <strong>{{ $nextInvoiceNo }}</strong></p>
        </div>
        <a href="{{ route('orders.index', ['tab' => 'ready_for_sale']) }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Order Management
        </a>
    </div>

    <x-alert-messages />

    <div class="erp-card p-4 mb-4">
        <form method="POST" action="{{ route('sales.store') }}">
            @csrf
            <input type="hidden" name="customer_order_item_id" value="{{ old('customer_order_item_id', $prefill['order_item_id'] ?? '') }}">
            <input type="hidden" name="karigar_job_id" value="{{ old('karigar_job_id', $prefill['karigar_job_id'] ?? '') }}">
            <input type="hidden" name="karigar_job_item_id" value="{{ old('karigar_job_item_id', $prefill['karigar_job_item_id'] ?? '') }}">
            <input type="hidden" name="metal" value="{{ old('metal', $prefill['metal'] ?? 'Gold') }}">
            <input type="hidden" name="redirect_back" value="{{ old('redirect_back', $prefill['redirect_back'] ?? '') }}">

            @if (! empty($prefill['order_no']))
                <div class="alert alert-light border small mb-3">
                    Linked Order: <strong>{{ $prefill['order_no'] }}</strong> &middot;
                    Customer: <strong>{{ $prefill['customer_name'] ?? '' }} ({{ $prefill['customer_phone'] ?? '' }})</strong>
                </div>
            @elseif (! empty($prefill['karigar_job_no']))
                <div class="alert alert-light border small mb-3">
                    Direct Karigar Job: <strong>{{ $prefill['karigar_job_no'] }}</strong> &middot;
                    Select Customer below to complete the sale.
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Customer *</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">-- Select Customer --</option>
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}" {{ (string) old('customer_id', $prefill['customer_id'] ?? '') === (string) $cust->id ? 'selected' : '' }}>
                                {{ $cust->name }} ({{ $cust->phone }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Bill Date *</label>
                    <input type="date" name="bill_date" class="form-control" value="{{ old('bill_date', date('Y-m-d')) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Item Name *</label>
                    <input type="text" name="item_name" class="form-control" value="{{ old('item_name', $prefill['item_name'] ?? '') }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Purity</label>
                    <input type="text" name="purity" class="form-control" value="{{ old('purity', $prefill['purity'] ?? '22K') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Qty *</label>
                    <input type="number" min="1" name="qty" class="form-control" value="{{ old('qty', $prefill['qty'] ?? 1) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Net Wt (g) *</label>
                    <input type="number" step="0.001" min="0.001" name="net_wt" class="form-control" value="{{ old('net_wt', $prefill['net_wt'] ?? 0) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Rate (&#8377;/g) *</label>
                    <input type="number" step="0.01" min="0" name="rate" class="form-control" value="{{ old('rate', 0) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Making Charges (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="making_charges" class="form-control" value="{{ old('making_charges', 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">GST (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="gst_pct" class="form-control" value="{{ old('gst_pct', 3) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Discount (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="discount" class="form-control" value="{{ old('discount', 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Paid Amount (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="paid_amount" class="form-control" value="{{ old('paid_amount', 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Payment Mode</label>
                    <select name="payment_mode" class="form-select">
                        <option value="Cash">Cash</option>
                        <option value="Bank">Bank</option>
                        <option value="UPI">UPI</option>
                        <option value="Card">Card</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-erp-primary px-4">
                    <i class="bi bi-check-lg me-1"></i> Save Sell Bill
                </button>
            </div>
        </form>
    </div>
@endsection
