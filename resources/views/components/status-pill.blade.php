@props(['status' => 'new'])

<span class="erp-status-pill erp-status-{{ $status }}">
    <span class="erp-status-dot"></span>
    {{ $status === 'delivery_completed' ? 'Delivered' : ucwords(str_replace('_', ' ', $status)) }}
</span>
