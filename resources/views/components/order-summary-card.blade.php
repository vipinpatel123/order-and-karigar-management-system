@props([
    'title',
    'count' => 0,
    'variant' => 'orange',
    'icon' => 'bi-bag',
])

<div class="erp-summary-card erp-card-{{ $variant }}">
    <div class="erp-summary-icon">
        <i class="bi {{ $icon }}"></i>
    </div>
    <div class="min-w-0">
        <div class="erp-summary-title text-truncate">{{ $title }}</div>
        <div class="erp-summary-count">{{ $count }}</div>
    </div>
</div>
