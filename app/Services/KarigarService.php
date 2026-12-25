<?php

namespace App\Services;

use App\Helpers\CalculationHelper;
use App\Helpers\CommonHelper;
use App\Models\AuditLog;
use App\Models\CustomerOrderItem;
use App\Models\Karigar;
use App\Models\KarigarJob;
use App\Models\KarigarJobItem;
use App\Models\KarigarLedgerEntry;
use App\Models\KarigarMaterialIssue;
use App\Models\KarigarWorkReceipt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KarigarService
{
    public function __construct(
        private readonly CommonService $commonService,
        private readonly StockService $stockService
    ) {}

    public function assignJob(CustomerOrderItem $item, array $validated): KarigarJob
    {
        return DB::transaction(function () use ($item, $validated) {
            $lockedItem = CustomerOrderItem::where('id', $item->id)->lockForUpdate()->firstOrFail();
            $maxQty = $lockedItem->remainingAssignableQty();

            if ($maxQty <= 0 || (int) $validated['assign_qty'] > $maxQty) {
                throw ValidationException::withMessages([
                    'assign_qty' => 'Assigned quantity exceeds available quantity.',
                ]);
            }

            $karigarId = $validated['karigar_id'] ?? null;
            if (! empty($karigarId)) {
                $isActive = Karigar::where('id', $karigarId)->where('is_active', true)->exists();
                if (! $isActive) {
                    throw ValidationException::withMessages([
                        'karigar_id' => 'Selected karigar is inactive or unavailable.',
                    ]);
                }
            } elseif (! empty($validated['new_karigar_name'])) {
                $karigar = Karigar::create([
                    'name' => trim((string) $validated['new_karigar_name']),
                    'phone' => $validated['new_karigar_phone'] ?? null,
                ]);
                $karigarId = $karigar->id;
            } else {
                throw ValidationException::withMessages([
                    'karigar_id' => 'Please select a karigar.',
                ]);
            }

            $jobNo = $this->commonService->nextKarigarJobNumber();

            $labourDetails = $validated['labour_details'] ?? null;
            $labourRate = (float) ($validated['labour_rate'] ?? 0);
            $labourType = $validated['labour_type'] ?? 'per_gram';
            if ($labourRate > 0) {
                $qty = (int) $validated['assign_qty'];
                $wt = (float) $validated['issued_gold_wt'];
                $calcTotal = match ($labourType) {
                    'per_gram' => round($labourRate * $wt, 2),
                    'per_piece' => round($labourRate * $qty, 2),
                    default => round($labourRate, 2),
                };
                $unitLabel = match ($labourType) {
                    'per_gram' => '/gm',
                    'per_piece' => '/pc',
                    default => 'fixed',
                };
                $labourDetails = '₹'.number_format($labourRate, 2)." {$unitLabel} (Total ₹".number_format($calcTotal, 2).')';
            }

            $job = KarigarJob::create([
                'job_no' => $jobNo,
                'customer_order_id' => $lockedItem->customer_order_id,
                'customer_order_item_id' => $lockedItem->id,
                'karigar_id' => $karigarId,
                'assigned_qty' => (int) $validated['assign_qty'],
                'issued_wt' => $validated['issued_gold_wt'],
                'issue_date' => $validated['issue_date'],
                'expected_completion_date' => $validated['expected_completion_date'] ?? null,
                'labour_details' => $labourDetails,
                'remarks' => $validated['remarks'] ?? null,
                'status' => 'assigned',
            ]);

            if ((float) $validated['issued_gold_wt'] > 0) {
                $purityPct = (float) ($lockedItem->purity_pct ?: CalculationHelper::extractPurityPercent($lockedItem->purity));
                $fineWt = round((float) $validated['issued_gold_wt'] * ($purityPct / 100), 3);

                KarigarMaterialIssue::create([
                    'karigar_job_id' => $job->id,
                    'issue_type' => 'issue',
                    'material_name' => $lockedItem->metal.' ('.$lockedItem->purity.')',
                    'gross_wt' => $validated['issued_gold_wt'],
                    'purity' => $purityPct,
                    'fine_wt' => $fineWt,
                    'issue_date' => $validated['issue_date'],
                    'remarks' => 'Initial issue on job assignment',
                ]);
            }

            $lockedItem->update([
                'karigar_id' => $karigarId,
                'karigar_job_no' => $jobNo,
                'assigned_qty' => $lockedItem->assigned_qty + (int) $validated['assign_qty'],
                'issued_gold_wt' => (float) $lockedItem->issued_gold_wt + (float) $validated['issued_gold_wt'],
                'status' => 'karigar_work',
            ]);

            $lockedItem->order->update(['is_draft' => false]);
            $lockedItem->order->syncStatusFromItems();

            return $job;
        });
    }

    public function issueMaterial(KarigarJob $job, array $validated): KarigarMaterialIssue
    {
        return DB::transaction(function () use ($job, $validated) {
            $lockedJob = KarigarJob::where('id', $job->id)->lockForUpdate()->firstOrFail();
            $fineWt = round((float) $validated['gross_wt'] * ((float) $validated['purity'] / 100), 3);

            $issue = KarigarMaterialIssue::create([
                'karigar_job_id' => $lockedJob->id,
                'issue_type' => $validated['issue_type'],
                'material_name' => trim($validated['material_name']),
                'gross_wt' => $validated['gross_wt'],
                'purity' => $validated['purity'],
                'fine_wt' => $fineWt,
                'issue_date' => $validated['issue_date'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            if ($validated['issue_type'] === 'issue') {
                $lockedJob->increment('issued_wt', (float) $validated['gross_wt']);
                $lockedJob->orderItem->increment('issued_gold_wt', (float) $validated['gross_wt']);
            }

            return $issue;
        });
    }

    public function receiveWork(CustomerOrderItem $item, array $validated): KarigarWorkReceipt
    {
        return DB::transaction(function () use ($item, $validated) {
            $lockedItem = CustomerOrderItem::where('id', $item->id)->lockForUpdate()->firstOrFail();
            $job = KarigarJob::where('id', $validated['karigar_job_id'])
                ->where('customer_order_item_id', $lockedItem->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $validated['received_qty'] > $job->remainingQty()) {
                throw ValidationException::withMessages([
                    'received_qty' => "Received quantity cannot exceed remaining job quantity ({$job->remainingQty()}).",
                ]);
            }

            if ((float) $validated['stone_wt'] > (float) $validated['gross_wt']) {
                throw ValidationException::withMessages([
                    'stone_wt' => 'Stone weight cannot exceed gross weight.',
                ]);
            }

            $metrics = CalculationHelper::computeKarigarReceiptMetrics(
                (float) $validated['gross_wt'],
                (float) $validated['stone_wt'],
                (float) $validated['tunch'],
                (float) $validated['wastage_pct'],
                (float) $validated['cd_purity']
            );

            $receipt = KarigarWorkReceipt::create([
                'receipt_no' => $this->commonService->nextWorkReceiptNumber(),
                'karigar_job_id' => $job->id,
                'received_qty' => (int) $validated['received_qty'],
                'gross_wt' => $validated['gross_wt'],
                'stone_wt' => $validated['stone_wt'],
                'net_wt' => $metrics['net_wt'],
                'tunch' => $validated['tunch'],
                'wastage_pct' => $validated['wastage_pct'],
                'wastage_wt' => $metrics['wastage_wt'],
                'cd_purity' => $validated['cd_purity'],
                'cd_wt' => $metrics['cd_wt'],
                'fine_wt' => $metrics['fine_wt'],
                'labour_amount' => $validated['labour_amount'],
                'receipt_date' => $validated['receipt_date'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $newJobReceived = $job->received_qty + (int) $validated['received_qty'];
            $job->update([
                'received_qty' => $newJobReceived,
                'status' => $newJobReceived >= $job->assigned_qty ? 'completed' : 'partial',
            ]);

            $lockedItem->update([
                'received_qty' => $lockedItem->received_qty + (int) $validated['received_qty'],
                'received_wt' => (float) $lockedItem->received_wt + $metrics['net_wt'],
                'wastage_wt' => (float) $lockedItem->wastage_wt + $metrics['wastage_wt'],
                'making_charges' => (float) $lockedItem->making_charges + (float) $validated['labour_amount'],
                'status' => 'purchase_pending',
            ]);

            $lockedItem->order->syncStatusFromItems();

            return $receipt;
        });
    }

    public function completeJob(KarigarJob $job): void
    {
        if ($job->remainingQty() > 0) {
            throw ValidationException::withMessages([
                'job' => "Cannot complete job {$job->job_no}; {$job->remainingQty()} piece(s) still pending receipt.",
            ]);
        }

        $job->update(['status' => 'completed']);
    }

    public function nextDirectJobNumber(): string
    {
        $settingService = app(KarigarSettingService::class);
        $setting = $settingService->getSettings();
        $cfg = $setting->numbering_config['job'] ?? KarigarSettingService::DEFAULT_NUMBERING['job'];
        $seq = max((int) ($cfg['next_seq'] ?? 1), ((int) (KarigarJob::withTrashed()->max('id') ?? 0)) + 1);

        do {
            $jobNo = $settingService->formatDocumentNumber('job', $setting, $seq);
            $seq++;
        } while (KarigarJob::withTrashed()->where('job_no', $jobNo)->exists());

        return $jobNo;
    }

    /**
     * Fetch dashboard counts and filtered paginated direct Karigar jobs.
     *
     * @return array<string, mixed>
     */
    public function dashboardData(array $filters): array
    {
        $baseQuery = KarigarJob::query()->where('job_source', 'direct');

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'karigar_work' => (clone $baseQuery)->where('status', 'karigar_work')->count(),
            'purchase_pending' => (clone $baseQuery)->where('status', 'purchase_pending')->count(),
            'ready_for_sale' => (clone $baseQuery)->where('status', 'ready_for_sale')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
            'pending_settlement' => (clone $baseQuery)->where('received_qty', '>', 0)
                ->where(fn ($q) => $q->where('gold_settled', false)->orWhere('labour_settled', false))
                ->count(),
            'urgent' => (clone $baseQuery)->where('is_urgent', true)->where('status', '!=', 'completed')->count(),
        ];

        $query = KarigarJob::with(['karigar', 'items', 'attachments', 'advances', 'workReceipts', 'goldSettlements', 'purchaseBills', 'sellBills'])
            ->where('job_source', 'direct');

        $tab = $filters['tab'] ?? 'all';
        if ($tab !== 'all' && in_array($tab, ['karigar_work', 'purchase_pending', 'ready_for_sale', 'completed'], true)) {
            $query->where('status', $tab);
        }

        $statusFilter = strtolower((string) ($filters['status'] ?? 'all'));
        if ($statusFilter === 'open') {
            $query->where('status', '!=', 'completed')->where('gold_settled', false);
        } elseif ($statusFilter === 'closed') {
            $query->where(fn ($q) => $q->where('status', 'completed')->orWhere('gold_settled', true));
        } elseif ($statusFilter !== '' && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if (! empty($filters['karigar_id'])) {
            $query->where('karigar_id', (int) $filters['karigar_id']);
        }

        if (! empty($filters['metal'])) {
            $metal = $filters['metal'];
            $query->whereHas('items', fn ($q) => $q->where('metal', $metal));
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('issue_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('issue_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['issue_date'])) {
            $query->whereDate('issue_date', $filters['issue_date']);
        }

        if (! empty($filters['expected_date'])) {
            $query->whereDate('expected_completion_date', $filters['expected_date']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('job_no', 'like', "%{$search}%")
                    ->orWhereHas('karigar', fn ($kq) => $kq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('items', fn ($iq) => $iq->where('item_name', 'like', "%{$search}%")->orWhere('metal', 'like', "%{$search}%"));
            });
        }

        $filteredAll = (clone $query)->get();
        $openJobs = $filteredAll->filter(fn ($j) => $j->status !== 'completed' && ! $j->gold_settled);
        $closedJobs = $filteredAll->filter(fn ($j) => $j->status === 'completed' || $j->gold_settled);

        $issuedPcs = (int) $filteredAll->sum('assigned_qty');
        $receivedPcs = (int) $filteredAll->sum('received_qty');
        $pendingPcs = max(0, $issuedPcs - $receivedPcs);

        $issuedCdGold = 0.0;
        $openPendingCdGold = 0.0;
        foreach ($filteredAll as $job) {
            $jobCd = (float) $job->items->sum(function ($it) {
                if ((float) $it->cd_wt > 0) {
                    return (float) $it->cd_wt;
                }
                $cdPur = (float) ($it->cd_purity ?: 99.5);

                return $cdPur > 0 ? round(((float) $it->fine_wt * 100) / $cdPur, 3) : (float) $it->fine_wt;
            });
            $issuedCdGold += $jobCd;

            if ($job->status !== 'completed' && ! $job->gold_settled) {
                $jobIssuedFine = (float) $job->items->sum('fine_wt');
                $jobRcvFine = (float) $job->workReceipts->sum('fine_wt')
                    + (float) $job->workReceipts->sum('unused_metal_fine')
                    + (float) $job->workReceipts->sum('scrap_fine');
                $remFine = max(0.0, round($jobIssuedFine - $jobRcvFine, 3));
                $cdPur = (float) ($job->items->first()?->cd_purity ?: 99.5);
                $openPendingCdGold += $cdPur > 0 ? round(($remFine * 100) / $cdPur, 3) : $remFine;
            }
        }

        $summary = [
            'total_jobs' => $filteredAll->count(),
            'open_jobs' => $openJobs->count(),
            'closed_jobs' => $closedJobs->count(),
            'issued_pcs' => $issuedPcs,
            'received_pcs' => $receivedPcs,
            'pending_pcs' => $pendingPcs,
            'issued_cd_gold' => round($issuedCdGold, 3),
            'open_pending_cd_gold' => round($openPendingCdGold, 3),
        ];

        $perPage = max(5, min(100, (int) ($filters['per_page'] ?? 10)));
        $jobs = $query->orderByDesc('is_urgent')->latest('id')->paginate($perPage);

        return [
            'counts' => $counts,
            'summary' => $summary,
            'jobs' => $jobs,
        ];
    }

    public function createKarigar(array $validated): Karigar
    {
        $phone = CommonHelper::normalizeIndianPhone((string) $validated['phone']);

        return DB::transaction(function () use ($validated, $phone) {
            $existing = Karigar::where('phone', $phone)->first();
            if ($existing) {
                $existing->update([
                    'name' => trim((string) $validated['name']),
                    'alternate_phone' => $validated['alternate_phone'] ?? $existing->alternate_phone,
                    'specialty' => $validated['specialty'] ?? $existing->specialty,
                    'default_wastage_pct' => $validated['default_wastage_pct'] ?? $existing->default_wastage_pct,
                    'address' => $validated['address'] ?? $existing->address,
                    'remarks' => $validated['remarks'] ?? $existing->remarks,
                    'is_active' => $validated['is_active'] ?? true,
                ]);

                return $existing->fresh();
            }

            return Karigar::create([
                'name' => trim((string) $validated['name']),
                'phone' => $phone,
                'alternate_phone' => $validated['alternate_phone'] ?? null,
                'specialty' => $validated['specialty'] ?? null,
                'default_wastage_pct' => round((float) ($validated['default_wastage_pct'] ?? 0), 3),
                'address' => $validated['address'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);
        });
    }

    /**
     * Create a new independent Direct Karigar Job.
     *
     * @param  array<int, UploadedFile>  $images
     * @param  array<int, UploadedFile>  $voices
     */
    public function createDirectJob(array $validated, array $images = [], array $voices = []): KarigarJob
    {
        return DB::transaction(function () use ($validated, $images, $voices) {
            $karigarId = ! empty($validated['karigar_id']) ? (int) $validated['karigar_id'] : null;
            if (! $karigarId) {
                $karigar = $this->createKarigar([
                    'name' => $validated['karigar_name'],
                    'phone' => $validated['karigar_phone'],
                ]);
                $karigarId = $karigar->id;
            }

            $jobNo = $this->nextDirectJobNumber();
            $otherCharges = round((float) ($validated['other_charges'] ?? 0), 2);

            $job = KarigarJob::create([
                'job_no' => $jobNo,
                'job_source' => 'direct',
                'is_urgent' => (bool) ($validated['is_urgent'] ?? false),
                'karigar_id' => $karigarId,
                'assigned_qty' => 0,
                'received_qty' => 0,
                'purchased_qty' => 0,
                'sold_qty' => 0,
                'issued_wt' => 0,
                'issue_date' => $validated['issue_date'],
                'expected_completion_date' => $validated['expected_completion_date'] ?? null,
                'other_charges' => $otherCharges,
                'remarks' => $validated['remarks'] ?? null,
                'status' => 'karigar_work',
            ]);

            $totals = $this->syncDirectJobItems($job, $validated['items']);
            $advanceSummary = $this->syncDirectJobAdvances($job, $validated);

            $totalAmount = round($totals['total_amount'] + $otherCharges, 2);
            $job->update([
                'assigned_qty' => $totals['total_qty'],
                'issued_wt' => $totals['total_net_wt'],
                'total_labour_amount' => $totals['total_labour'],
                'total_amount' => $totalAmount,
                'cash_advance' => $advanceSummary['cash_advance'],
                'online_advance' => $advanceSummary['online_advance'],
                'gold_advance_gm' => $advanceSummary['gold_advance_gm'],
                'silver_advance_gm' => $advanceSummary['silver_advance_gm'],
                'total_paid' => $advanceSummary['total_paid'],
            ]);

            if ($totals['gold_fine_wt'] > 0) {
                KarigarLedgerEntry::updateOrCreate(
                    ['unique_key' => "direct_job_issue_gold_{$job->id}"],
                    [
                        'karigar_id' => $karigarId,
                        'karigar_job_id' => $job->id,
                        'entry_type' => 'issue',
                        'metal' => 'Gold',
                        'gross_wt' => $totals['gold_gross_wt'],
                        'fine_wt' => $totals['gold_fine_wt'],
                        'cash_amount' => 0,
                        'direction' => 'debit',
                        'entry_date' => $validated['issue_date'],
                        'remarks' => "Issued via Direct Job {$jobNo}",
                    ]
                );
            }

            if ($totals['silver_fine_wt'] > 0) {
                KarigarLedgerEntry::updateOrCreate(
                    ['unique_key' => "direct_job_issue_silver_{$job->id}"],
                    [
                        'karigar_id' => $karigarId,
                        'karigar_job_id' => $job->id,
                        'entry_type' => 'issue',
                        'metal' => 'Silver',
                        'gross_wt' => $totals['silver_gross_wt'],
                        'fine_wt' => $totals['silver_fine_wt'],
                        'cash_amount' => 0,
                        'direction' => 'debit',
                        'entry_date' => $validated['issue_date'],
                        'remarks' => "Issued via Direct Job {$jobNo}",
                    ]
                );
            }

            $this->storeDirectAttachments($job, $images, $voices);

            if (! empty($validated['deduct_from_stock']) && $totals['gold_fine_wt'] > 0) {
                $source = $validated['stock_source'] ?? 'bullion';
                $this->stockService->deductForKarigarIssue($source, (float) $totals['gold_fine_wt'], $job->id, $jobNo);
            }

            AuditLog::create([
                'action' => 'direct_karigar_job_created',
                'auditable_type' => KarigarJob::class,
                'auditable_id' => $job->id,
                'payload' => ['job_no' => $jobNo, 'karigar_id' => $karigarId, 'qty' => $totals['total_qty']],
            ]);

            return $job->fresh(['karigar', 'items', 'attachments', 'advances']);
        });
    }

    /**
     * Update an existing Direct Karigar Job.
     *
     * @param  array<int, UploadedFile>  $images
     * @param  array<int, UploadedFile>  $voices
     */
    public function updateDirectJob(KarigarJob $job, array $validated, array $images = [], array $voices = []): KarigarJob
    {
        return DB::transaction(function () use ($job, $validated, $images, $voices) {
            $lockedJob = KarigarJob::where('id', $job->id)->lockForUpdate()->firstOrFail();

            $karigarId = ! empty($validated['karigar_id']) ? (int) $validated['karigar_id'] : $lockedJob->karigar_id;
            $otherCharges = round((float) ($validated['other_charges'] ?? 0), 2);

            $lockedJob->update([
                'karigar_id' => $karigarId,
                'is_urgent' => (bool) ($validated['is_urgent'] ?? false),
                'issue_date' => $validated['issue_date'],
                'expected_completion_date' => $validated['expected_completion_date'] ?? null,
                'other_charges' => $otherCharges,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $totals = $this->syncDirectJobItems($lockedJob, $validated['items']);
            $advanceSummary = $this->syncDirectJobAdvances($lockedJob, $validated);

            $lockedJob->update([
                'assigned_qty' => $totals['total_qty'],
                'issued_wt' => $totals['total_net_wt'],
                'total_labour_amount' => $totals['total_labour'],
                'total_amount' => round($totals['total_amount'] + $otherCharges, 2),
                'cash_advance' => $advanceSummary['cash_advance'],
                'online_advance' => $advanceSummary['online_advance'],
                'gold_advance_gm' => $advanceSummary['gold_advance_gm'],
                'silver_advance_gm' => $advanceSummary['silver_advance_gm'],
                'total_paid' => $advanceSummary['total_paid'],
            ]);

            $lockedJob->syncDirectStatusFromItems();
            $this->storeDirectAttachments($lockedJob, $images, $voices);

            return $lockedJob->fresh(['karigar', 'items', 'attachments', 'advances']);
        });
    }

    public function receiveDirectWork(KarigarJob $job, array $validated): KarigarWorkReceipt
    {
        return DB::transaction(function () use ($job, $validated) {
            $lockedJob = KarigarJob::where('id', $job->id)->lockForUpdate()->firstOrFail();
            $jobItem = KarigarJobItem::where('id', $validated['karigar_job_item_id'])
                ->where('karigar_job_id', $lockedJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            $receivedQty = (int) $validated['received_qty'];
            $remaining = $jobItem->remainingReceiveQty();
            if ($receivedQty <= 0 || $receivedQty > $remaining) {
                throw ValidationException::withMessages([
                    'received_qty' => "Receive quantity ({$receivedQty}) exceeds pending quantity ({$remaining}).",
                ]);
            }

            $metrics = CalculationHelper::computeKarigarReceiptMetrics(
                (float) $validated['gross_wt'],
                (float) ($validated['stone_wt'] ?? 0),
                (float) $validated['tunch'],
                (float) ($validated['wastage_pct'] ?? 0),
                (float) ($validated['cd_purity'] ?? $validated['tunch'])
            );

            $receiptNo = 'KWR-'.date('Ymd').'-'.str_pad((string) ((KarigarWorkReceipt::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);

            $unusedWt = round((float) ($validated['unused_metal_wt'] ?? 0), 3);
            $unusedFine = round($unusedWt * ((float) $validated['tunch'] / 100), 3);
            $scrapWt = round((float) ($validated['scrap_wt'] ?? 0), 3);
            $scrapFine = round($scrapWt * ((float) $validated['tunch'] / 100), 3);

            $receipt = KarigarWorkReceipt::create([
                'receipt_no' => $receiptNo,
                'karigar_job_id' => $lockedJob->id,
                'karigar_job_item_id' => $jobItem->id,
                'received_qty' => $receivedQty,
                'gross_wt' => round((float) $validated['gross_wt'], 3),
                'stone_wt' => round((float) ($validated['stone_wt'] ?? 0), 3),
                'net_wt' => $metrics['net_wt'],
                'tunch' => round((float) $validated['tunch'], 3),
                'wastage_pct' => round((float) ($validated['wastage_pct'] ?? 0), 3),
                'wastage_wt' => $metrics['wastage_wt'],
                'cd_purity' => round((float) ($validated['cd_purity'] ?? $validated['tunch']), 3),
                'cd_wt' => $metrics['cd_wt'],
                'fine_wt' => $metrics['fine_wt'],
                'unused_metal_wt' => $unusedWt,
                'unused_metal_fine' => $unusedFine,
                'scrap_wt' => $scrapWt,
                'scrap_fine' => $scrapFine,
                'labour_amount' => round((float) ($validated['labour_amount'] ?? 0), 2),
                'receipt_date' => $validated['receipt_date'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $jobItem->update([
                'received_qty' => $jobItem->received_qty + $receivedQty,
            ]);

            $lockedJob->syncDirectStatusFromItems();

            KarigarLedgerEntry::create([
                'karigar_id' => $lockedJob->karigar_id,
                'karigar_job_id' => $lockedJob->id,
                'entry_type' => 'receipt',
                'metal' => $jobItem->metal,
                'gross_wt' => round((float) $validated['gross_wt'], 3),
                'fine_wt' => $metrics['fine_wt'],
                'cash_amount' => round((float) ($validated['labour_amount'] ?? 0), 2),
                'direction' => 'credit',
                'entry_date' => $validated['receipt_date'],
                'unique_key' => "work_receipt_{$receipt->id}",
                'remarks' => "Work Receipt {$receiptNo} ({$jobItem->item_name})",
            ]);

            if ($unusedFine > 0) {
                KarigarLedgerEntry::create([
                    'karigar_id' => $lockedJob->karigar_id,
                    'karigar_job_id' => $lockedJob->id,
                    'entry_type' => 'unused_return',
                    'metal' => $jobItem->metal,
                    'gross_wt' => $unusedWt,
                    'fine_wt' => $unusedFine,
                    'cash_amount' => 0,
                    'direction' => 'credit',
                    'entry_date' => $validated['receipt_date'],
                    'unique_key' => "work_receipt_unused_{$receipt->id}",
                    'remarks' => "Unused Metal Returned ({$receiptNo})",
                ]);
            }

            if ($scrapFine > 0) {
                KarigarLedgerEntry::create([
                    'karigar_id' => $lockedJob->karigar_id,
                    'karigar_job_id' => $lockedJob->id,
                    'entry_type' => 'scrap_return',
                    'metal' => $jobItem->metal,
                    'gross_wt' => $scrapWt,
                    'fine_wt' => $scrapFine,
                    'cash_amount' => 0,
                    'direction' => 'credit',
                    'entry_date' => $validated['receipt_date'],
                    'unique_key' => "work_receipt_scrap_{$receipt->id}",
                    'remarks' => "Scrap Metal Returned ({$receiptNo})",
                ]);
            }

            return $receipt;
        });
    }

    /**
     * @return array<string, float|int>
     */
    private function syncDirectJobItems(KarigarJob $job, array $items): array
    {
        $keepIds = [];
        $totalQty = 0;
        $totalNetWt = 0.0;
        $totalLabour = 0.0;
        $totalAmount = 0.0;
        $goldGross = 0.0;
        $goldFine = 0.0;
        $silverGross = 0.0;
        $silverFine = 0.0;

        foreach ($items as $itemData) {
            $metrics = CalculationHelper::computeKarigarGridItemMetrics([
                'qty' => $itemData['qty'],
                'gross_wt' => $itemData['gross_wt'],
                'less_wt' => $itemData['less_wt'] ?? 0,
                'stone_wt' => $itemData['stone_wt'] ?? 0,
                'purity_pct' => $itemData['purity_pct'] ?? 91.67,
                'wastage_pct' => $itemData['wastage_pct'] ?? 0,
                'cd_purity' => $itemData['cd_purity'] ?? 99.50,
                'metal_rate' => $itemData['metal_rate'] ?? 0,
                'making_charges' => $itemData['making_charges'] ?? 0,
                'making_unit' => $itemData['making_unit'] ?? 'per_gram',
                'labour_charges' => $itemData['labour_charges'] ?? 0,
            ]);

            $payload = [
                'customer_order_item_id' => $itemData['customer_order_item_id'] ?? null,
                'metal' => $itemData['metal'],
                'carat' => $itemData['metal'] === 'Silver' ? null : ($itemData['carat'] ?? '22K'),
                'purity' => $itemData['purity'] ?? ($itemData['metal'] === 'Silver' ? '999' : '22K'),
                'purity_pct' => $metrics['purity_pct'],
                'metal_rate' => $metrics['gold_rate'],
                'jewellery_type' => $itemData['jewellery_type'] ?? null,
                'item_name' => trim((string) $itemData['item_name']),
                'size' => $itemData['size'] ?? null,
                'qty' => (int) $itemData['qty'],
                'gross_wt' => $metrics['gross_wt'],
                'less_wt' => $metrics['less_wt'],
                'stone_wt' => $metrics['stone_wt'],
                'wastage_wt' => $metrics['wastage_wt'],
                'wastage_pct' => $metrics['wastage_pct'],
                'net_wt' => $metrics['net_wt'],
                'fine_wt' => $metrics['fine_wt'],
                'cd_purity' => $metrics['cd_purity'],
                'cd_wt' => $metrics['cd_wt'],
                'making_charges' => $metrics['making_charges'],
                'making_unit' => $metrics['making_unit'],
                'labour_charges' => $metrics['labour_amount'],
                'item_total' => $metrics['estimated_amount'],
                'remarks' => $itemData['remarks'] ?? null,
            ];

            $existing = ! empty($itemData['id'])
                ? $job->items()->where('id', (int) $itemData['id'])->first()
                : null;

            if ($existing) {
                $existing->update($payload);
                $keepIds[] = $existing->id;
            } else {
                $created = $job->items()->create($payload);
                $keepIds[] = $created->id;
            }

            $totalQty += (int) $itemData['qty'];
            $totalNetWt += $metrics['net_wt'];
            $totalLabour += $metrics['labour_amount'];
            $totalAmount += $metrics['estimated_amount'];

            if ($itemData['metal'] === 'Silver') {
                $silverGross += $metrics['gross_wt'];
                $silverFine += $metrics['fine_wt'];
            } else {
                $goldGross += $metrics['gross_wt'];
                $goldFine += $metrics['fine_wt'];
            }
        }

        $job->items()
            ->whereNotIn('id', $keepIds)
            ->where('received_qty', 0)
            ->where('purchased_qty', 0)
            ->where('sold_qty', 0)
            ->delete();

        return [
            'total_qty' => $totalQty,
            'total_net_wt' => round($totalNetWt, 3),
            'total_labour' => round($totalLabour, 2),
            'total_amount' => round($totalAmount, 2),
            'gold_gross_wt' => round($goldGross, 3),
            'gold_fine_wt' => round($goldFine, 3),
            'silver_gross_wt' => round($silverGross, 3),
            'silver_fine_wt' => round($silverFine, 3),
        ];
    }

    /**
     * @return array<string, float>
     */
    private function syncDirectJobAdvances(KarigarJob $job, array $validated): array
    {
        $job->advances()->delete();

        $cashAdvance = round((float) ($validated['cash_advance'] ?? 0), 2);
        $onlineTotal = 0.0;
        $goldGm = 0.0;
        $silverGm = 0.0;
        $metalCashEq = 0.0;

        if ($cashAdvance > 0) {
            $job->advances()->create([
                'payment_mode' => 'cash',
                'amount' => $cashAdvance,
            ]);
        }

        foreach ($validated['online_advances'] ?? [] as $row) {
            $amount = round((float) ($row['amount'] ?? 0), 2);
            if ($amount <= 0) {
                continue;
            }
            $onlineTotal += $amount;
            $job->advances()->create([
                'payment_mode' => 'online',
                'bank_account_id' => $row['bank_account_id'] ?? null,
                'bank_name' => $row['bank_name'] ?? 'Bank',
                'reference_no' => $row['reference_no'] ?? null,
                'amount' => $amount,
            ]);
        }

        foreach ($validated['metal_advances'] ?? [] as $row) {
            $netWt = round((float) ($row['net_wt'] ?? 0), 3);
            $tunch = min(100.0, max(0.0, round((float) ($row['tunch_pct'] ?? 0), 3)));
            $fineWt = round($netWt * ($tunch / 100), 3);
            $rate = round((float) ($row['rate_per_gm'] ?? 0), 2);
            $amount = round($fineWt * $rate, 2);

            if ($row['metal'] === 'Silver') {
                $silverGm += $fineWt;
                $mode = 'silver_metal';
            } else {
                $goldGm += $fineWt;
                $mode = 'gold_metal';
            }
            $metalCashEq += $amount;

            $job->advances()->create([
                'payment_mode' => $mode,
                'metal_type' => $row['metal_type'] ?? 'Kacha',
                'jewellery_type' => $row['jewellery_type'] ?? null,
                'gross_wt' => round((float) ($row['gross_wt'] ?? $netWt), 3),
                'net_wt' => $netWt,
                'tunch_pct' => $tunch,
                'fine_wt' => $fineWt,
                'rate_per_gm' => $rate,
                'amount' => $amount,
            ]);
        }

        return [
            'cash_advance' => round($cashAdvance, 2),
            'online_advance' => round($onlineTotal, 2),
            'gold_advance_gm' => round($goldGm, 3),
            'silver_advance_gm' => round($silverGm, 3),
            'total_paid' => round($cashAdvance + $onlineTotal + $metalCashEq, 2),
        ];
    }

    /**
     * @param  array<int, UploadedFile>  $images
     * @param  array<int, UploadedFile>  $voices
     */
    private function storeDirectAttachments(KarigarJob $job, array $images, array $voices): void
    {
        foreach ($images as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $path = $file->store("karigar-attachments/{$job->id}/images", 'public');
            $job->attachments()->create([
                'attachment_type' => 'image',
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize() ?? 0,
            ]);
        }

        foreach ($voices as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $path = $file->store("karigar-attachments/{$job->id}/voices", 'public');
            $job->attachments()->create([
                'attachment_type' => 'voice',
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize() ?? 0,
            ]);
        }
    }
}
