<?php

namespace App\Services;

use App\Models\CustomerOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportService
{
    public const CATEGORIES = [
        'karigar_list' => 'Karigar List',
        'all_orders' => 'All Orders',
        'billing_list' => 'Billing List',
        'master_orders' => 'Master Orders',
    ];

    public function __construct(
        private readonly OrderService $orderService
    ) {}

    /**
     * @return array<string, int>
     */
    public function getCategoryCounts(?Request $request = null): array
    {
        $base = $request ? $this->orderService->filteredOrdersQuery($request) : CustomerOrder::query();

        return [
            'karigar_list' => (clone $base)->whereHas('items', fn ($q) => $q->where('status', 'karigar_work'))->count(),
            'all_orders' => (clone $base)->whereIn('status', ['new', 'draft', 'karigar_work', 'purchase_pending'])->count(),
            'billing_list' => (clone $base)->whereHas('items', function ($q) {
                $q->whereIn('status', ['purchase_pending', 'ready_for_sale'])
                    ->orWhereColumn('purchased_qty', '>', 'sold_qty')
                    ->orWhereColumn('sold_qty', '>', 'delivered_qty');
            })->count(),
            'master_orders' => (clone $base)->count(),
        ];
    }

    public function getCategoryOrders(string $category, Request $request): Collection
    {
        $query = $this->orderService->filteredOrdersQuery($request);
        $this->applyCategoryFilter($query, $category);

        return $query->get();
    }

    public function applyCategoryFilter(Builder $query, string $category): void
    {
        match ($category) {
            'karigar_list' => $query->whereHas('items', fn ($q) => $q->where('status', 'karigar_work')),
            'all_orders' => $query->whereIn('status', ['new', 'draft', 'karigar_work', 'purchase_pending']),
            'billing_list' => $query->whereHas('items', function ($q) {
                $q->whereIn('status', ['purchase_pending', 'ready_for_sale'])
                    ->orWhereColumn('purchased_qty', '>', 'sold_qty')
                    ->orWhereColumn('sold_qty', '>', 'delivered_qty');
            }),
            default => null,
        };
    }

    public function categoryTitle(string $category): string
    {
        return self::CATEGORIES[$category] ?? 'Master Orders';
    }
}
