<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Helpers\CommonHelper;
use App\Http\Requests\ReceiveDirectKarigarWorkRequest;
use App\Http\Requests\StoreDirectKarigarJobRequest;
use App\Http\Requests\StoreKarigarAdvanceRecoveryRequest;
use App\Http\Requests\StoreKarigarAdvanceVoucherRequest;
use App\Http\Requests\StoreKarigarGoldSettlementRequest;
use App\Http\Requests\StoreKarigarLabourPaymentRequest;
use App\Http\Requests\StoreKarigarRequest;
use App\Models\BankAccount;
use App\Models\CustomerOrderItem;
use App\Models\Karigar;
use App\Models\KarigarAdvanceVoucher;
use App\Models\KarigarJob;
use App\Models\KarigarLedgerEntry;
use App\Models\OrderSetting;
use App\Services\KarigarService;
use App\Services\KarigarSettingService;
use App\Services\KarigarSettlementService;
use App\Services\StockService;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KarigarController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly KarigarService $karigarService,
        private readonly KarigarSettlementService $settlementService,
        private readonly StockService $stockService,
        private readonly KarigarSettingService $settingService
    ) {}

    public function index(Request $request): View
    {
        $karigarSetting = $this->settingService->getSettings();
        $filters = $request->only(['tab', 'search', 'karigar_id', 'metal', 'status', 'from_date', 'to_date', 'issue_date', 'expected_date', 'per_page']);
        if (empty($filters['per_page'])) {
            $filters['per_page'] = $karigarSetting->default_per_page ?: 10;
        }
        $data = $this->karigarService->dashboardData($filters);

        $karigars = Karigar::where('is_active', true)->orderBy('name')->get();
        $bankAccounts = class_exists(BankAccount::class) ? BankAccount::orderBy('bank_name')->get() : collect();
        $settings = OrderSetting::first() ?? new OrderSetting;

        return view('karigar.index', [
            'pageTitle' => 'Karigar Work Jobs',
            'counts' => $data['counts'],
            'summary' => $data['summary'],
            'jobs' => $data['jobs'],
            'filters' => $filters,
            'karigars' => $karigars,
            'bankAccounts' => $bankAccounts,
            'metalMasters' => CommonHelper::METAL_MASTERS,
            'jewelleryTypes' => CommonHelper::JEWELLERY_TYPES,
            'productNames' => CommonHelper::PRODUCT_NAMES,
            'nextJobNo' => $this->karigarService->nextDirectJobNumber(),
            'nextKarigarCode' => 'KAR-'.str_pad((string) ((Karigar::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT),
            'settings' => $settings,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $request->only(['tab', 'search', 'karigar_id', 'metal', 'status', 'from_date', 'to_date', 'issue_date', 'expected_date', 'per_page', 'page']);
        $data = $this->karigarService->dashboardData($filters);

        $tableHtml = view('karigar.partials.jobs_table_rows', [
            'jobs' => $data['jobs'],
        ])->render();

        $cardsHtml = view('karigar.partials.jobs_cards', [
            'jobs' => $data['jobs'],
        ])->render();

        $paginationHtml = view('karigar.partials.pagination', [
            'jobs' => $data['jobs'],
        ])->render();

        return $this->successResponse('Karigar dashboard loaded.', [
            'counts' => $data['counts'],
            'summary' => $data['summary'],
            'table_html' => $tableHtml,
            'cards_html' => $cardsHtml,
            'pagination_html' => $paginationHtml,
            'total' => $data['jobs']->total(),
        ]);
    }

    public function searchKarigars(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = Karigar::where('is_active', true);
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $karigars = $query->orderBy('name')->limit(15)->get([
            'id', 'name', 'phone', 'specialty', 'default_wastage_pct', 'cash_balance', 'gold_balance', 'silver_balance',
        ]);

        return $this->successResponse('Karigars fetched.', ['karigars' => $karigars]);
    }

    public function storeKarigar(StoreKarigarRequest $request): JsonResponse
    {
        try {
            $karigar = $this->karigarService->createKarigar($request->validated());
            $nextCode = 'KAR-'.str_pad((string) ((Karigar::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);

            return $this->successResponse("Karigar {$karigar->name} saved successfully.", [
                'karigar' => $karigar,
                'karigar_code' => 'KAR-'.str_pad((string) $karigar->id, 4, '0', STR_PAD_LEFT),
                'next_karigar_code' => $nextCode,
            ], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->errorResponse('Failed to save Karigar: '.$e->getMessage(), [], 500);
        }
    }

    public function storeJob(StoreDirectKarigarJobRequest $request): JsonResponse
    {
        try {
            $job = $this->karigarService->createDirectJob(
                $request->validated(),
                $request->file('images', []),
                $request->file('voices', [])
            );

            return $this->successResponse("Karigar Job {$job->job_no} created successfully.", [
                'job' => $job,
            ], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->errorResponse('Failed to create Karigar Job: '.$e->getMessage(), [], 500);
        }
    }

    public function updateJob(StoreDirectKarigarJobRequest $request, KarigarJob $job): JsonResponse
    {
        try {
            $updated = $this->karigarService->updateDirectJob(
                $job,
                $request->validated(),
                $request->file('images', []),
                $request->file('voices', [])
            );

            return $this->successResponse("Karigar Job {$updated->job_no} updated successfully.", [
                'job' => $updated,
            ]);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->errorResponse('Failed to update Karigar Job: '.$e->getMessage(), [], 500);
        }
    }

    public function showJob(KarigarJob $job): JsonResponse
    {
        $job->load([
            'karigar',
            'items',
            'attachments',
            'advances',
            'materialIssues',
            'workReceipts',
            'purchaseBills',
            'sellBills.customer',
        ]);

        return $this->successResponse('Job details fetched.', ['job' => $job]);
    }

    public function receiveWork(ReceiveDirectKarigarWorkRequest $request, KarigarJob $job): JsonResponse
    {
        try {
            $receipt = $this->karigarService->receiveDirectWork($job, $request->validated());

            return $this->successResponse("Work Receipt {$receipt->receipt_no} recorded.", [
                'receipt' => $receipt,
            ]);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->errorResponse('Failed to receive work: '.$e->getMessage(), [], 500);
        }
    }

    public function deleteJob(KarigarJob $job): JsonResponse
    {
        if ($job->purchaseBills()->exists() || $job->sellBills()->exists()) {
            return $this->errorResponse('Cannot delete job with linked Purchase or Sell Bills.', [], 422);
        }

        $job->delete();

        return $this->successResponse("Karigar Job {$job->job_no} moved to deleted jobs.");
    }

    public function deletedJobs(): JsonResponse
    {
        $jobs = KarigarJob::onlyTrashed()
            ->where('job_source', 'direct')
            ->with(['karigar', 'items'])
            ->latest('deleted_at')
            ->get();

        return $this->successResponse('Deleted jobs fetched.', ['jobs' => $jobs]);
    }

    public function restoreJob(int $id): JsonResponse
    {
        $job = KarigarJob::onlyTrashed()->where('job_source', 'direct')->findOrFail($id);
        $job->restore();

        return $this->successResponse("Karigar Job {$job->job_no} restored.");
    }

    public function ledger(Karigar $karigar): JsonResponse
    {
        $entries = KarigarLedgerEntry::with('job')
            ->where('karigar_id', $karigar->id)
            ->latest('entry_date')
            ->latest('id')
            ->limit(100)
            ->get();

        $goldIssued = (float) KarigarLedgerEntry::where('karigar_id', $karigar->id)
            ->where('metal', 'Gold')->where('direction', 'debit')->sum('fine_wt');
        $goldReturned = (float) KarigarLedgerEntry::where('karigar_id', $karigar->id)
            ->where('metal', 'Gold')->where('direction', 'credit')->sum('fine_wt');

        $silverIssued = (float) KarigarLedgerEntry::where('karigar_id', $karigar->id)
            ->where('metal', 'Silver')->where('direction', 'debit')->sum('fine_wt');
        $silverReturned = (float) KarigarLedgerEntry::where('karigar_id', $karigar->id)
            ->where('metal', 'Silver')->where('direction', 'credit')->sum('fine_wt');

        $cashDebit = (float) KarigarLedgerEntry::where('karigar_id', $karigar->id)
            ->where('direction', 'debit')->sum('cash_amount');
        $cashCredit = (float) KarigarLedgerEntry::where('karigar_id', $karigar->id)
            ->where('direction', 'credit')->sum('cash_amount');

        return $this->successResponse('Karigar ledger loaded.', [
            'karigar' => $karigar,
            'entries' => $entries,
            'summary' => [
                'gold_balance_gm' => round($goldIssued - $goldReturned, 3),
                'silver_balance_gm' => round($silverIssued - $silverReturned, 3),
                'cash_balance' => round($cashCredit - $cashDebit, 2),
            ],
        ]);
    }

    public function settleLedger(Request $request, Karigar $karigar): JsonResponse
    {
        $validated = $request->validate([
            'metal' => ['nullable', 'in:Gold,Silver'],
            'fine_wt' => ['nullable', 'numeric', 'min:0'],
            'cash_amount' => ['nullable', 'numeric', 'min:0'],
            'direction' => ['required', 'in:debit,credit'],
            'entry_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        if ((float) ($validated['fine_wt'] ?? 0) <= 0 && (float) ($validated['cash_amount'] ?? 0) <= 0) {
            return $this->errorResponse('Enter either fine weight or cash amount to settle.', [], 422);
        }

        $entry = DB::transaction(fn () => KarigarLedgerEntry::create([
            'karigar_id' => $karigar->id,
            'entry_type' => 'settlement',
            'metal' => $validated['metal'] ?? null,
            'gross_wt' => round((float) ($validated['fine_wt'] ?? 0), 3),
            'fine_wt' => round((float) ($validated['fine_wt'] ?? 0), 3),
            'cash_amount' => round((float) ($validated['cash_amount'] ?? 0), 2),
            'direction' => $validated['direction'],
            'entry_date' => $validated['entry_date'],
            'remarks' => $validated['remarks'] ?? 'Karigar Settlement',
        ]));

        return $this->successResponse('Settlement recorded.', ['entry' => $entry]);
    }

    public function printJobSlip(KarigarJob $job): Response
    {
        $job->load(['karigar', 'items', 'advances', 'workReceipts']);
        $settings = OrderSetting::first() ?? new OrderSetting;

        $pdf = Pdf::loadView('karigar.pdf.job-slip', [
            'job' => $job,
            'settings' => $settings,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("{$job->job_no}.pdf");
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['tab', 'search', 'karigar_id', 'metal', 'status', 'issue_date', 'expected_date']);
        $filters['per_page'] = 100;
        $data = $this->karigarService->dashboardData($filters);
        $settings = OrderSetting::first() ?? new OrderSetting;

        $pdf = Pdf::loadView('karigar.pdf.report', [
            'jobs' => $data['jobs']->items(),
            'counts' => $data['counts'],
            'filters' => $filters,
            'settings' => $settings,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('karigar-jobs-report.pdf');
    }

    public function exportXlsx(Request $request): StreamedResponse
    {
        $filters = $request->only(['tab', 'search', 'karigar_id', 'metal', 'status', 'issue_date', 'expected_date']);
        $filters['per_page'] = 100;
        $data = $this->karigarService->dashboardData($filters);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Karigar Jobs');

        $headers = ['Job ID', 'Urgent', 'Karigar', 'Mobile', 'Items', 'Metal', 'Assigned Qty', 'Received Qty', 'Purchased Qty', 'Sold Qty', 'Issued Wt (g)', 'Issue Date', 'Expected Date', 'Status'];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($data['jobs']->items() as $job) {
            $itemNames = $job->items->pluck('item_name')->implode(', ');
            $metals = $job->items->pluck('metal')->unique()->implode(', ');
            $sheet->fromArray([
                $job->job_no,
                $job->is_urgent ? 'URGENT' : 'Normal',
                $job->karigar?->name ?? '—',
                $job->karigar?->phone ?? '—',
                $itemNames ?: '—',
                $metals ?: '—',
                $job->assigned_qty,
                $job->received_qty,
                $job->purchased_qty,
                $job->sold_qty,
                number_format((float) $job->issued_wt, 3, '.', ''),
                $job->issue_date?->format('d M Y') ?? '—',
                $job->expected_completion_date?->format('d M Y') ?? '—',
                strtoupper(str_replace('_', ' ', $job->status)),
            ], null, "A{$row}");
            $row++;
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'karigar-jobs-'.date('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function goldSettlementPreview(KarigarJob $job): JsonResponse
    {
        return $this->successResponse('Gold settlement preview loaded.', $this->settlementService->getGoldSettlementPreview($job));
    }

    public function settleGold(StoreKarigarGoldSettlementRequest $request, KarigarJob $job): JsonResponse
    {
        try {
            $settlement = $this->settlementService->settleGold($job, $request->validated());

            return $this->successResponse("Gold Settlement {$settlement->settlement_no} saved.", ['settlement' => $settlement], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->errorResponse('Failed to settle gold: '.$e->getMessage(), [], 500);
        }
    }

    public function labourSettlementPreview(KarigarJob $job): JsonResponse
    {
        return $this->successResponse('Labour settlement preview loaded.', $this->settlementService->getLabourSettlementPreview($job));
    }

    public function settleLabour(StoreKarigarLabourPaymentRequest $request, KarigarJob $job): JsonResponse
    {
        try {
            $payment = $this->settlementService->settleLabour($job, $request->validated());

            return $this->successResponse("Labour Payment {$payment->payment_no} saved.", ['payment' => $payment], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->errorResponse('Failed to settle labour: '.$e->getMessage(), [], 500);
        }
    }

    public function vouchers(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'karigar_id', 'voucher_type', 'recovery_status', 'from_date']);
        $data = $this->settlementService->getAdvanceLedgerDashboard($filters);

        $tableHtml = view('karigar.partials.vouchers_table_rows', [
            'vouchers' => $data['vouchers'],
        ])->render();

        return $this->successResponse('Vouchers loaded.', [
            'summary' => $data['summary'],
            'vouchers' => $data['vouchers']->items(),
            'table_html' => $tableHtml,
            'total' => $data['vouchers']->total(),
            'next_voucher_no' => $this->settlementService->nextVoucherNumber(),
            'next_recovery_no' => $this->settlementService->nextRecoveryNumber(),
        ]);
    }

    public function storeVoucher(StoreKarigarAdvanceVoucherRequest $request): JsonResponse
    {
        try {
            $voucher = $this->settlementService->createAdvanceVoucher($request->validated());

            return $this->successResponse("Voucher {$voucher->voucher_no} saved.", ['voucher' => $voucher], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->errorResponse('Failed to save voucher: '.$e->getMessage(), [], 500);
        }
    }

    public function recoverVoucher(StoreKarigarAdvanceRecoveryRequest $request, KarigarAdvanceVoucher $voucher): JsonResponse
    {
        try {
            $recovery = $this->settlementService->recoverAdvanceVoucher($voucher, $request->validated());

            return $this->successResponse('Advance recovery recorded.', ['recovery' => $recovery], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->errorResponse('Failed to recover advance: '.$e->getMessage(), [], 500);
        }
    }

    public function account(Request $request, Karigar $karigar): JsonResponse
    {
        $data = $this->settlementService->getKarigarAccount($karigar, $request->only(['from_date', 'to_date', 'till_date']));

        return $this->successResponse('Karigar account loaded.', $data);
    }

    public function reports(Request $request): JsonResponse
    {
        if ($request->filled('view_mode') || ! $request->filled('type')) {
            $filters = $request->only(['view_mode', 'as_of_date', 'from_date', 'to_date', 'karigar_id', 'search']);
            $data = $this->settlementService->getKarigarWiseWorkAndLedgerReport($filters);
            $tableHtml = view('karigar.partials.report_table_rows', [
                'rows' => $data['rows'],
                'totals' => $data['totals'],
            ])->render();

            return $this->successResponse('Karigar report loaded.', [
                'view_mode' => $data['view_mode'],
                'karigar_count' => $data['karigar_count'],
                'totals' => $data['totals'],
                'rows' => $data['rows'],
                'table_html' => $tableHtml,
            ]);
        }

        $type = (string) $request->query('type', 'job_summary');
        $data = $this->settlementService->getReportData($type, $request->only(['from_date', 'to_date', 'till_date', 'karigar_id', 'metal']));

        return $this->successResponse('Report loaded.', $data);
    }

    public function issueWorkPage(): View
    {
        $karigars = Karigar::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone', 'specialty']);
        $stockBalances = $this->stockService->getAvailableGoldStockBySource();
        $orderItems = CustomerOrderItem::with('order.customer')
            ->whereHas('order')
            ->whereColumn('assigned_qty', '<', 'qty')
            ->latest('id')
            ->limit(100)
            ->get();

        return view('karigar.issue-work', [
            'pageTitle' => 'Issue Karigar Work',
            'nextJobNo' => $this->karigarService->nextDirectJobNumber(),
            'karigars' => $karigars,
            'karigarsCount' => $karigars->count(),
            'karigarSetting' => $this->settingService->getSettings(),
            'productNames' => array_values(array_unique(array_merge(
                CommonHelper::PRODUCT_NAMES['Gold'] ?? [],
                CommonHelper::PRODUCT_NAMES['Silver'] ?? []
            ))),
            'stockBalances' => $stockBalances,
            'orderItems' => $orderItems,
        ]);
    }

    public function advanceEmergencyPage(Request $request): View
    {
        $filters = $request->only(['search', 'karigar_id', 'voucher_type', 'recovery_status', 'from_date']);
        $data = $this->settlementService->getAdvanceLedgerDashboard($filters);

        $karigars = Karigar::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']);
        $jobs = KarigarJob::where('job_source', 'direct')
            ->where('status', '!=', 'completed')
            ->latest('id')
            ->get(['id', 'job_no', 'karigar_id', 'total_labour_amount', 'other_charges', 'labour_paid_amount']);
        $bankAccounts = class_exists(BankAccount::class) ? BankAccount::orderBy('bank_name')->get() : collect();

        return view('karigar.advance-emergency', [
            'pageTitle' => 'Advance & Emergency Fund Ledger',
            'summary' => $data['summary'],
            'vouchers' => $data['vouchers'],
            'filters' => $filters,
            'karigars' => $karigars,
            'jobs' => $jobs,
            'bankAccounts' => $bankAccounts,
            'nextVoucherNo' => $this->settlementService->nextVoucherNumber(),
            'nextRecoveryNo' => $this->settlementService->nextRecoveryNumber(),
        ]);
    }

    public function reportPage(Request $request): View
    {
        $filters = $request->only(['view_mode', 'as_of_date', 'from_date', 'to_date', 'karigar_id', 'search']);
        $data = $this->settlementService->getKarigarWiseWorkAndLedgerReport($filters);
        $karigars = Karigar::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']);

        return view('karigar.report-page', [
            'pageTitle' => 'Karigar-Wise Work & Ledger Report',
            'karigars' => $karigars,
            'rows' => $data['rows'],
            'totals' => $data['totals'],
            'karigarCount' => $data['karigar_count'],
            'filters' => $filters,
        ]);
    }

    public function accountPage(Request $request, Karigar $karigar): View
    {
        $accountData = $this->settlementService->getKarigarAccount(
            $karigar,
            $request->only(['from_date', 'to_date', 'till_date'])
        );

        return view('karigar.account', [
            'pageTitle' => "Karigar Account — {$karigar->name}",
            'karigar' => $karigar,
            'accountData' => $accountData,
        ]);
    }
}
