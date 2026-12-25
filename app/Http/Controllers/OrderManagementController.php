<?php

namespace App\Http\Controllers;

use App\Helpers\CommonHelper;
use App\Http\Requests\AssignKarigarRequest;
use App\Http\Requests\ConfirmDeliveryRequest;
use App\Http\Requests\ReceiveWorkRequest;
use App\Http\Requests\StoreOrUpdateOrderRequest;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use App\Models\Karigar;
use App\Models\KarigarJob;
use App\Services\CommonService;
use App\Services\ExcelExportService;
use App\Services\KarigarService;
use App\Services\OrderService;
use App\Services\PdfService;
use App\Services\ReportService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderManagementController extends Controller
{
    use ApiResponse;

    private const PURCHASE_ROUTE_CANDIDATES = [
        'purchases.create',
        'purchase.create',
        'purchase-bills.create',
        'purchases.index',
    ];

    private const SELL_ROUTE_CANDIDATES = [
        'sales.create',
        'sell.create',
        'sell-bills.create',
        'sales.index',
    ];

    public function __construct(
        private readonly OrderService $orderService,
        private readonly KarigarService $karigarService,
        private readonly CommonService $commonService,
        private readonly ReportService $reportService,
        private readonly PdfService $pdfService,
        private readonly ExcelExportService $excelExportService
    ) {}

    public function index(Request $request): View
    {
        $counts = $this->computeTabCounts();
        $perPage = $this->resolvePerPage($request);

        $orders = $this->orderService->filteredOrdersQuery($request)
            ->paginate($perPage)
            ->withQueryString();

        $customers = Customer::orderBy('name')->get();
        $customerBalances = [];
        foreach ($customers as $customer) {
            $customerBalances[$customer->id] = $customer->balances();
        }

        return view('orders.index', [
            'pageTitle' => 'Order Management',
            'orders' => $orders,
            'customers' => $customers,
            'customerBalances' => $customerBalances,
            'karigars' => Karigar::where('is_active', true)->orderBy('name')->get(),
            'bankAccounts' => BankAccount::where('is_active', true)->orderBy('id')->get(),
            'counts' => $counts,
            'reportCounts' => $this->reportService->getCategoryCounts($request),
            'deletedCount' => CustomerOrder::onlyTrashed()->count(),
            'perPage' => $perPage,
            'nextOrderNum' => $this->commonService->previewNextOrderNumber(),
            'metalMasters' => CommonHelper::METAL_MASTERS,
            'jewelleryTypes' => CommonHelper::JEWELLERY_TYPES,
            'productNames' => CommonHelper::PRODUCT_NAMES,
            'purchaseRouteName' => CommonHelper::resolveExistingRoute(self::PURCHASE_ROUTE_CANDIDATES),
            'sellRouteName' => CommonHelper::resolveExistingRoute(self::SELL_ROUTE_CANDIDATES),
            'activeTab' => $request->query('tab', 'all'),
            'filters' => [
                'q' => $request->query('q', ''),
                'order_date' => $request->query('order_date', ''),
                'delivery_date' => $request->query('delivery_date', ''),
                'karigar_id' => $request->query('karigar_id', ''),
                'status' => $request->query('status', ''),
            ],
        ]);
    }

    public function dashboardData(Request $request): JsonResponse
    {
        $counts = $this->computeTabCounts();
        $perPage = $this->resolvePerPage($request);
        $activeTab = (string) $request->query('tab', 'all');

        $orders = $this->orderService->filteredOrdersQuery($request)
            ->paginate($perPage)
            ->withQueryString();

        $tableHtml = view('orders.partials.orders-table', [
            'orders' => $orders,
            'perPage' => $perPage,
            'purchaseRouteName' => CommonHelper::resolveExistingRoute(self::PURCHASE_ROUTE_CANDIDATES),
            'sellRouteName' => CommonHelper::resolveExistingRoute(self::SELL_ROUTE_CANDIDATES),
        ])->render();

        return $this->successResponse('Dashboard refreshed.', [
            'counts' => $counts,
            'report_counts' => $this->reportService->getCategoryCounts($request),
            'deleted_count' => CustomerOrder::onlyTrashed()->count(),
            'active_tab' => $activeTab,
            'table_html' => $tableHtml,
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * @return array<string, int>
     */
    private function computeTabCounts(): array
    {
        $allOrders = CustomerOrder::with('items')->get();

        return [
            'all' => $allOrders->count(),
            'karigar_work' => $allOrders->filter(fn ($o) => $o->items->contains('status', 'karigar_work'))->count(),
            'purchase_pending' => $allOrders->filter(fn ($o) => $o->items->contains(fn ($i) => $i->status === 'purchase_pending' || ($i->received_qty > 0 && $i->remainingPurchaseQty() > 0)))->count(),
            'ready_for_sale' => $allOrders->filter(fn ($o) => $o->items->contains(fn ($i) => $i->availableForSaleQty() > 0 || $i->remainingDeliveryQty() > 0))->count(),
            'delivery_completed' => $allOrders->filter(fn ($o) => $o->status === 'delivery_completed')->count(),
        ];
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', 15);

        return in_array($perPage, [5, 10, 15, 25, 50], true) ? $perPage : 15;
    }

    public function customerBalance(Customer $customer): JsonResponse
    {
        return $this->successResponse('Customer balance fetched.', $customer->balances());
    }

    public function storeOrder(StoreOrUpdateOrderRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['submission_token'])) {
            $tokenKey = 'order_submit_'.sha1($validated['submission_token']);
            if (! Cache::add($tokenKey, true, now()->addMinutes(5))) {
                if ($request->expectsJson()) {
                    return $this->errorResponse('Duplicate order submission prevented.', null, 409);
                }

                return redirect()
                    ->route('orders.index')
                    ->with('warning', 'Duplicate order submission prevented.');
            }
        }

        try {
            $order = $this->orderService->createOrder($validated, $request);
            $actionType = $validated['action_type'] ?? 'submit';
            $message = $actionType === 'draft'
                ? 'Order saved as draft.'
                : ($order->is_urgent ? 'Urgent customer order created successfully.' : 'Customer order created successfully.');

            if ($request->expectsJson()) {
                return $this->successResponse($message, [
                    'order' => $order,
                    'print_url' => $actionType === 'create_and_print' ? route('orders.print', $order) : null,
                ], 201);
            }

            if ($actionType === 'create_and_print') {
                return redirect()->route('orders.print', $order);
            }

            return redirect()->route('orders.index')->with('success', $message);
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to save order.', null, 500);
            }

            return back()->withInput()->withErrors(['order' => 'Unable to save order.']);
        }
    }

    public function updateOrder(StoreOrUpdateOrderRequest $request, CustomerOrder $order): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $actionType = $validated['action_type'] ?? 'submit';

        try {
            $updatedOrder = $this->orderService->updateOrder($order, $validated, $request);

            if ($request->expectsJson()) {
                return $this->successResponse('Order updated successfully.', [
                    'order' => $updatedOrder,
                    'print_url' => $actionType === 'create_and_print' ? route('orders.print', $updatedOrder) : null,
                ]);
            }

            if ($actionType === 'create_and_print') {
                return redirect()->route('orders.print', $updatedOrder);
            }

            return redirect()->route('orders.index')->with('success', 'Order updated successfully.');
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to update order.', null, 500);
            }

            return back()->withInput()->withErrors(['order' => 'Unable to update order.']);
        }
    }

    public function destroyOrder(Request $request, CustomerOrder $order): JsonResponse|RedirectResponse
    {
        try {
            $this->orderService->softDeleteOrder($order);

            if ($request->expectsJson()) {
                return $this->successResponse("Order {$order->order_no} moved to Deleted Orders.");
            }

            return redirect()
                ->route('orders.index')
                ->with('success', "Order {$order->order_no} moved to Deleted Orders.");
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse('Validation failed', $e->errors(), 422);
            }

            return redirect()->route('orders.index')->withErrors($e->errors());
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to delete order.', null, 500);
            }

            return redirect()->route('orders.index')->withErrors(['delete' => 'Unable to delete order.']);
        }
    }

    public function restoreOrder(Request $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $order = $this->orderService->restoreOrder($id);

            if ($request->expectsJson()) {
                return $this->successResponse("Order {$order->order_no} restored successfully.", ['order' => $order]);
            }

            return redirect()
                ->route('orders.index')
                ->with('success', "Order {$order->order_no} restored successfully.");
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to restore order.', null, 500);
            }

            return redirect()->route('orders.index')->withErrors(['restore' => 'Unable to restore order.']);
        }
    }

    public function assignKarigar(AssignKarigarRequest $request, CustomerOrderItem $item): JsonResponse|RedirectResponse
    {
        try {
            $job = $this->karigarService->assignJob($item, $request->validated());

            if ($request->expectsJson()) {
                return $this->successResponse('Karigar job assigned successfully.', ['job' => $job]);
            }

            return redirect()
                ->route('orders.index', ['tab' => 'karigar_work'])
                ->with('success', 'Karigar job assigned successfully.');
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse('Validation failed', $e->errors(), 422);
            }

            return back()->withErrors($e->errors());
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to assign karigar.', null, 500);
            }

            return back()->withErrors(['karigar_id' => 'Unable to assign karigar.']);
        }
    }

    public function issueMaterial(Request $request, KarigarJob $job): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'issue_type' => ['required', 'in:issue,return_scrap,return_unused'],
            'material_name' => ['required', 'string', 'max:100'],
            'gross_wt' => ['required', 'numeric', 'min:0.001'],
            'purity' => ['required', 'numeric', 'min:0.001', 'max:100'],
            'issue_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $issue = $this->karigarService->issueMaterial($job, $validated);

            if ($request->expectsJson()) {
                return $this->successResponse('Material transaction recorded for job '.$job->job_no.'.', ['issue' => $issue]);
            }

            return redirect()
                ->route('orders.index', ['tab' => 'karigar_work'])
                ->with('success', 'Material transaction recorded for job '.$job->job_no.'.');
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to record material transaction.', null, 500);
            }

            return back()->withErrors(['material' => 'Unable to record material transaction.']);
        }
    }

    public function receiveWork(ReceiveWorkRequest $request, CustomerOrderItem $item): JsonResponse|RedirectResponse
    {
        try {
            $receipt = $this->karigarService->receiveWork($item, $request->validated());

            if ($request->expectsJson()) {
                return $this->successResponse('Finished jewellery received and moved to Purchase Pending.', ['receipt' => $receipt]);
            }

            return redirect()
                ->route('orders.index', ['tab' => 'purchase_pending'])
                ->with('success', 'Finished jewellery received and moved to Purchase Pending.');
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse('Validation failed', $e->errors(), 422);
            }

            return back()->withErrors($e->errors());
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to receive karigar work.', null, 500);
            }

            return back()->withErrors(['receive_work' => 'Unable to receive karigar work.']);
        }
    }

    public function completeJob(Request $request, KarigarJob $job): JsonResponse|RedirectResponse
    {
        try {
            $this->karigarService->completeJob($job);

            if ($request->expectsJson()) {
                return $this->successResponse("Job {$job->job_no} marked completed.");
            }

            return redirect()
                ->route('orders.index', ['tab' => 'karigar_work'])
                ->with('success', "Job {$job->job_no} marked completed.");
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse('Validation failed', $e->errors(), 422);
            }

            return back()->withErrors($e->errors());
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to complete karigar job.', null, 500);
            }

            return back()->withErrors(['job' => 'Unable to complete karigar job.']);
        }
    }

    public function confirmDelivery(ConfirmDeliveryRequest $request, CustomerOrderItem $item): JsonResponse|RedirectResponse
    {
        try {
            $delivery = $this->orderService->confirmDelivery($item, $request->validated());

            if ($request->expectsJson()) {
                return $this->successResponse('Delivery confirmed successfully.', ['delivery' => $delivery]);
            }

            return redirect()
                ->route('orders.index', ['tab' => 'delivery_completed'])
                ->with('success', 'Delivery confirmed successfully.');
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse('Validation failed', $e->errors(), 422);
            }

            return back()->withErrors($e->errors());
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to confirm delivery.', null, 500);
            }

            return back()->withErrors(['deliver_qty' => 'Unable to confirm delivery.']);
        }
    }

    public function redirectToPurchase(CustomerOrderItem $item): RedirectResponse
    {
        $routeName = CommonHelper::resolveExistingRoute(self::PURCHASE_ROUTE_CANDIDATES);

        if (! $routeName) {
            return redirect()
                ->route('orders.index', ['tab' => 'purchase_pending'])
                ->with('warning', 'Purchase Billing module route not found in this project. Order status was NOT changed.');
        }

        $item->load(['order.customer', 'karigar']);

        return redirect()->route($routeName, [
            'order_id' => $item->customer_order_id,
            'order_no' => $item->order->order_no,
            'order_item_id' => $item->id,
            'karigar_job_no' => $item->karigar_job_no,
            'karigar_id' => $item->karigar_id,
            'karigar_name' => $item->karigar?->name,
            'item_name' => $item->item_name,
            'purity' => $item->purity,
            'qty' => $item->remainingPurchaseQty(),
            'received_wt' => $item->received_wt,
            'making_charges' => $item->making_charges,
            'redirect_back' => route('orders.index'),
        ]);
    }

    public function redirectToSell(CustomerOrderItem $item): RedirectResponse
    {
        $routeName = CommonHelper::resolveExistingRoute(self::SELL_ROUTE_CANDIDATES);

        if (! $routeName) {
            return redirect()
                ->route('orders.index', ['tab' => 'ready_for_sale'])
                ->with('warning', 'Sell Billing module route not found in this project. Order status was NOT changed.');
        }

        $item->load(['order.customer']);

        return redirect()->route($routeName, [
            'order_id' => $item->customer_order_id,
            'order_no' => $item->order->order_no,
            'order_item_id' => $item->id,
            'customer_id' => $item->order->customer_id,
            'customer_name' => $item->order->customer->name,
            'customer_phone' => $item->order->customer->phone,
            'item_name' => $item->item_name,
            'purity' => $item->purity,
            'qty' => $item->availableForSaleQty(),
            'net_wt' => $item->received_wt,
            'redirect_back' => route('orders.index'),
        ]);
    }

    public function summaryData(Request $request): JsonResponse
    {
        return response()->json($this->orderService->buildSummaryData($request));
    }

    public function deletedData(Request $request): JsonResponse
    {
        return response()->json($this->orderService->buildDeletedData($request));
    }

    public function printOrder(CustomerOrder $order): Response
    {
        return $this->pdfService->renderOrderReceipt($order, false);
    }

    public function downloadOrderPdf(CustomerOrder $order): Response
    {
        return $this->pdfService->renderOrderReceipt($order, true);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $category = (string) $request->query('category', 'master_orders');

        return $this->excelExportService->exportCategoryXlsx($category, $request);
    }

    public function exportPdf(Request $request): Response
    {
        $category = (string) $request->query('category', 'master_orders');
        $download = $request->boolean('download');

        return $this->pdfService->renderCategoryReport($category, $request, $download);
    }

    public function searchKarigars(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = Karigar::where('is_active', true)->orderBy('name');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        return $this->successResponse('Karigars fetched.', [
            'karigars' => $query->limit(10)->get(['id', 'name', 'phone']),
        ]);
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = Customer::query()->orderBy('name');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $customers = $query->limit(10)->get(['id', 'name', 'phone']);
        $ids = $customers->pluck('id');
        $balances = CustomerLedgerEntry::query()
            ->whereIn('customer_id', $ids)
            ->selectRaw('customer_id, SUM(cash_credit) as cash, SUM(gold_credit) as gold, SUM(silver_credit) as silver')
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $results = $customers->map(function ($c) use ($balances) {
            $b = $balances->get($c->id);

            return [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'balances' => [
                    'cash' => round((float) ($b->cash ?? 0), 2),
                    'gold' => round((float) ($b->gold ?? 0), 3),
                    'silver' => round((float) ($b->silver ?? 0), 3),
                ],
            ];
        })->values();

        return $this->successResponse('Customers fetched.', ['customers' => $results]);
    }
}
