@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Overview</h2>
            <p class="text-muted mb-0 small">
                Live summary of Customer Orders and Karigar Manufacturing.
            </p>
        </div>
        <div>
            <a href="{{ route('orders.index', ['tab' => 'new']) }}" class="btn btn-erp-primary px-3">
                <i class="bi bi-plus-lg me-1"></i> Open Order Management
            </a>
        </div>
    </div>

    <div class="row g-3 g-md-4 mb-4">
        @foreach ($summaryCards as $card)
            <div class="col-12 col-sm-6 col-xl-4">
                <x-stat-card
                    :title="$card['title']"
                    :value="$card['value']"
                    :subtitle="$card['subtitle']"
                    :icon="$card['icon']"
                />
            </div>
        @endforeach
    </div>

    <div class="erp-card overflow-hidden">
        <div class="p-3 p-md-4 border-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3"
             style="border-color: var(--erp-border) !important;">
            <div>
                <h3 class="h6 fw-semibold mb-1">Recent Orders &amp; Karigar Activity</h3>
                <p class="small text-muted mb-0">Latest customer orders from the database.</p>
            </div>

            <div class="d-flex flex-column flex-sm-row gap-2">
                <div class="input-group input-group-sm" style="min-width: 220px;">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input id="dashboardTableSearch"
                           type="text"
                           class="form-control border-start-0"
                           placeholder="Search orders or customer...">
                </div>

                <select id="dashboardStatusFilter" class="form-select form-select-sm" style="min-width: 160px;">
                    <option value="">All Status</option>
                    <option value="new">New</option>
                    <option value="karigar_work">Karigar Work</option>
                    <option value="purchase_pending">Purchase Pending</option>
                    <option value="ready_for_sale">Ready for Sale</option>
                    <option value="delivery_completed">Delivery Completed</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table erp-table mb-0">
                <thead>
                    <tr>
                        <th>Order No</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Order Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="dashboardTableBody">
                    @forelse ($recentOrders as $order)
                        <tr data-row="true" data-status="{{ $order->status }}">
                            <td class="fw-semibold">
                                <a href="{{ route('orders.index') }}" class="text-decoration-none text-dark">
                                    {{ $order->order_no }}
                                </a>
                            </td>
                            <td>
                                <div>{{ $order->customer->name }}</div>
                                <div class="small text-muted">{{ $order->customer->phone }}</div>
                            </td>
                            <td>{{ $order->items->count() }} item(s)</td>
                            <td>{{ $order->order_date?->format('d M Y') }}</td>
                            <td>
                                <span class="erp-status-badge erp-status-{{ $order->status }}">
                                    {{ ucwords(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                <div class="fw-medium">No records yet</div>
                                <div class="small">Create your first order from <a href="{{ route('orders.index') }}">Order Management</a>.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
