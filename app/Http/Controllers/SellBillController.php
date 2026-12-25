<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\SellBill;
use App\Services\SellBillService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SellBillController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SellBillService $sellBillService
    ) {}

    public function index(): View
    {
        $bills = SellBill::with(['items', 'customer', 'order'])
            ->latest('id')
            ->paginate(15);

        return view('sales.create', [
            'pageTitle' => 'Sell Billing',
            'bills' => $bills,
            'customers' => Customer::orderBy('name')->get(),
            'prefill' => [],
            'nextInvoiceNo' => $this->sellBillService->nextInvoiceNumber(),
        ]);
    }

    public function create(Request $request): View
    {
        $bills = SellBill::with(['items', 'customer', 'order'])
            ->latest('id')
            ->paginate(10);

        return view('sales.create', [
            'pageTitle' => 'Sell Billing',
            'bills' => $bills,
            'customers' => Customer::orderBy('name')->get(),
            'nextInvoiceNo' => $this->sellBillService->nextInvoiceNumber(),
            'prefill' => [
                'order_id' => $request->query('order_id'),
                'order_no' => $request->query('order_no'),
                'order_item_id' => $request->query('order_item_id'),
                'karigar_job_id' => $request->query('karigar_job_id'),
                'karigar_job_item_id' => $request->query('karigar_job_item_id'),
                'karigar_job_no' => $request->query('karigar_job_no'),
                'customer_id' => $request->query('customer_id'),
                'customer_name' => $request->query('customer_name'),
                'customer_phone' => $request->query('customer_phone'),
                'item_name' => $request->query('item_name'),
                'metal' => $request->query('metal', 'Gold'),
                'purity' => $request->query('purity', '22K'),
                'qty' => $request->query('qty', 1),
                'net_wt' => $request->query('net_wt', 0),
                'redirect_back' => $request->query('redirect_back'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'customer_order_item_id' => ['nullable', 'exists:customer_order_items,id'],
            'karigar_job_id' => ['nullable', 'exists:karigar_jobs,id'],
            'karigar_job_item_id' => ['nullable', 'exists:karigar_job_items,id'],
            'customer_id' => ['required', 'exists:customers,id'],
            'bill_date' => ['required', 'date'],
            'item_name' => ['required', 'string', 'max:255'],
            'metal' => ['nullable', 'string', 'max:30'],
            'purity' => ['nullable', 'string', 'max:30'],
            'qty' => ['required', 'integer', 'min:1'],
            'net_wt' => ['required', 'numeric', 'min:0.001'],
            'rate' => ['required', 'numeric', 'min:0'],
            'making_charges' => ['nullable', 'numeric', 'min:0'],
            'gst_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', 'in:Cash,Bank,UPI,Card'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'redirect_back' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $bill = $this->sellBillService->createFromOrder($validated);

            if ($request->expectsJson()) {
                return $this->successResponse("Sell Bill {$bill->invoice_no} saved successfully.", ['bill' => $bill], 201);
            }

            if (! empty($validated['redirect_back'])) {
                return redirect()->to($validated['redirect_back'])
                    ->with('success', "Sell Bill {$bill->invoice_no} saved. Confirm delivery when handed over.");
            }

            return redirect()->route('orders.index')
                ->with('success', "Sell Bill {$bill->invoice_no} saved successfully.");
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse('Validation failed', $e->errors(), 422);
            }

            return back()->withInput()->withErrors($e->errors());
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->errorResponse('Unable to save sell bill.', null, 500);
            }

            return back()->withInput()->withErrors(['bill' => 'Unable to save sell bill.']);
        }
    }
}
