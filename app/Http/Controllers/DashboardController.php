<?php

namespace App\Http\Controllers;

use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Jewellery ERP dashboard with live order metrics.
     */
    public function index(): View
    {
        $totalOrders = CustomerOrder::count();
        $pendingOrders = CustomerOrder::where('status', '!=', 'delivery_completed')->count();
        $activeKarigarJobs = CustomerOrderItem::where('status', 'karigar_work')->count();
        $pendingKarigarWork = CustomerOrderItem::where('status', 'new')->count();
        $readyJewellery = CustomerOrderItem::where('status', 'ready_for_sale')->sum('purchased_qty');

        $summaryCards = [
            [
                'title' => 'Total Customer Orders',
                'value' => (string) $totalOrders,
                'subtitle' => 'All recorded customer orders',
                'icon' => 'bi-bag-check',
            ],
            [
                'title' => 'Pending Orders',
                'value' => (string) $pendingOrders,
                'subtitle' => 'Awaiting completion or delivery',
                'icon' => 'bi-hourglass-split',
            ],
            [
                'title' => 'Active Karigar Jobs',
                'value' => (string) $activeKarigarJobs,
                'subtitle' => 'Currently in manufacturing',
                'icon' => 'bi-tools',
            ],
            [
                'title' => 'Pending Karigar Work',
                'value' => (string) $pendingKarigarWork,
                'subtitle' => 'Awaiting karigar assignment',
                'icon' => 'bi-exclamation-circle',
            ],
            [
                'title' => 'Ready Jewellery',
                'value' => (string) $readyJewellery,
                'subtitle' => 'Purchased qty ready for sale',
                'icon' => 'bi-gem',
            ],
            [
                'title' => 'Total Sales',
                'value' => '₹0.00',
                'subtitle' => 'Linked to Sell Billing module',
                'icon' => 'bi-currency-rupee',
            ],
        ];

        $recentOrders = CustomerOrder::with(['customer', 'items'])
            ->latest('id')
            ->take(10)
            ->get();

        return view('dashboard.index', [
            'pageTitle' => 'Dashboard',
            'summaryCards' => $summaryCards,
            'recentOrders' => $recentOrders,
        ]);
    }
}
