@props([
    'title',
    'value' => '0',
    'subtitle' => '',
    'icon' => 'bi-grid',
])

<div class="erp-card p-3 p-md-4 h-100">
    <div class="d-flex align-items-start justify-content-between gap-3">
        <div>
            <div class="small fw-medium text-muted mb-1">{{ $title }}</div>
            <div class="erp-stat-value mb-1">{{ $value }}</div>
            @if ($subtitle !== '')
                <div class="small text-muted">{{ $subtitle }}</div>
            @endif
        </div>
        <div class="erp-stat-icon">
            <i class="bi {{ $icon }}"></i>
        </div>
    </div>
</div>
