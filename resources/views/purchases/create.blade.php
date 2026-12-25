@extends('layouts.app')

@section('title', 'Purchase Billing')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Purchase Billing</h1>
            <p class="text-muted small mb-0">Bill No: <strong>{{ $nextBillNo }}</strong></p>
        </div>
        <a href="{{ route('orders.index', ['tab' => 'purchase_pending']) }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Order Management
        </a>
    </div>

    <x-alert-messages />

    <div class="erp-card p-4 mb-4">
        <form method="POST" action="{{ route('purchases.store') }}">
            @csrf
            <input type="hidden" name="customer_order_item_id" value="{{ old('customer_order_item_id', $prefill['order_item_id'] ?? '') }}">
            <input type="hidden" name="karigar_job_id" value="{{ old('karigar_job_id', $prefill['karigar_job_id'] ?? '') }}">
            <input type="hidden" name="karigar_job_item_id" value="{{ old('karigar_job_item_id', $prefill['karigar_job_item_id'] ?? '') }}">
            <input type="hidden" name="karigar_id" value="{{ old('karigar_id', $prefill['karigar_id'] ?? '') }}">
            <input type="hidden" name="karigar_job_no" value="{{ old('karigar_job_no', $prefill['karigar_job_no'] ?? '') }}">
            <input type="hidden" name="metal" value="{{ old('metal', $prefill['metal'] ?? 'Gold') }}">
            <input type="hidden" name="redirect_back" value="{{ old('redirect_back', $prefill['redirect_back'] ?? '') }}">

            @if (! empty($prefill['order_no']) || ! empty($prefill['karigar_job_no']))
                <div class="alert alert-light border small mb-3">
                    @if (! empty($prefill['order_no']))
                        Linked Order: <strong>{{ $prefill['order_no'] }}</strong> &middot;
                    @endif
                    Karigar Job: <strong>{{ $prefill['karigar_job_no'] ?? '—' }}</strong>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Supplier / Karigar Name *</label>
                    <input type="text" name="supplier_name" class="form-control" value="{{ old('supplier_name', $prefill['karigar_name'] ?? '') }}" required>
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
                    <input type="number" step="0.001" min="0.001" name="net_wt" class="form-control" value="{{ old('net_wt', $prefill['received_wt'] ?? 0) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Rate (&#8377;/g) *</label>
                    <input type="number" step="0.01" min="0" name="rate" class="form-control" value="{{ old('rate', 0) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Making Charges (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="making_charges" class="form-control" value="{{ old('making_charges', $prefill['making_charges'] ?? 0) }}">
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
                    <i class="bi bi-check-lg me-1"></i> Save Purchase Bill
                </button>
            </div>
        </form>
    </div>
@endsection
