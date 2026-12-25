<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Karigar;
use App\Models\KarigarAdvanceRecovery;
use App\Models\KarigarAdvanceVoucher;
use App\Models\KarigarGoldSettlement;
use App\Models\KarigarJob;
use App\Models\KarigarLabourPayment;
use App\Models\KarigarLedgerEntry;
use App\Models\KarigarWorkReceipt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KarigarSettlementService
{
    public function getGoldSettlementPreview(KarigarJob $job): array
    {
        $job->load(['karigar', 'items', 'workReceipts', 'goldSettlements']);

        $issuedFine = round((float) $job->items->sum('fine_wt'), 3);
        $agreedWastage = round((float) $job->items->sum('wastage_wt'), 3);
        $finishedFine = round((float) $job->workReceipts->sum('fine_wt'), 3);
        $unusedFine = round((float) $job->workReceipts->sum('unused_metal_fine'), 3);
        $scrapFine = round((float) $job->workReceipts->sum('scrap_fine'), 3);

        $actualLoss = round($issuedFine - $finishedFine - $unusedFine - $scrapFine, 3);
        $excessOrShortage = round($actualLoss - $agreedWastage, 3);

        $direction = 'balanced';
        if ($excessOrShortage > 0.001) {
            $direction = 'take_from_karigar';
        } elseif ($excessOrShortage < -0.001) {
            $direction = 'give_karigar';
        }

        $cdPurity = (float) ($job->items->first()?->cd_purity ?? 99.500);
        $absDiff = abs($excessOrShortage);
        $cdWt = $cdPurity > 0 ? round(($absDiff * 100) / $cdPurity, 3) : $absDiff;

        return [
            'job' => $job,
            'issued_fine_wt' => $issuedFine,
            'finished_fine_wt' => $finishedFine,
            'unused_fine_wt' => $unusedFine,
            'scrap_fine_wt' => $scrapFine,
            'actual_gold_loss' => $actualLoss,
            'agreed_wastage_wt' => $agreedWastage,
            'excess_or_shortage_wt' => $excessOrShortage,
            'direction' => $direction,
            'cd_purity' => $cdPurity,
            'cd_wt' => $cdWt,
            'history' => $job->goldSettlements,
        ];
    }

    public function settleGold(KarigarJob $job, array $validated): KarigarGoldSettlement
    {
        return DB::transaction(function () use ($job, $validated) {
            $lockedJob = KarigarJob::where('id', $job->id)->lockForUpdate()->firstOrFail();

            if ($lockedJob->gold_settled) {
                throw ValidationException::withMessages([
                    'job' => 'Gold settlement is already completed for this job.',
                ]);
            }

            if ($lockedJob->received_qty <= 0) {
                throw ValidationException::withMessages([
                    'job' => 'Cannot settle gold before any work is received.',
                ]);
            }

            if ($lockedJob->remainingQty() > 0) {
                throw ValidationException::withMessages([
                    'job' => "Cannot close job while {$lockedJob->remainingQty()} piece(s) are still pending receipt.",
                ]);
            }

            $preview = $this->getGoldSettlementPreview($lockedJob);
            $agreedWastage = isset($validated['agreed_wastage_wt'])
                ? round((float) $validated['agreed_wastage_wt'], 3)
                : (float) $preview['agreed_wastage_wt'];
            $excessOrShortage = round((float) $preview['actual_gold_loss'] - $agreedWastage, 3);
            $cdPurity = round((float) $validated['cd_purity'], 3);
            $cdWt = $cdPurity > 0 ? round((abs($excessOrShortage) * 100) / $cdPurity, 3) : abs($excessOrShortage);

            $direction = 'balanced';
            if ($excessOrShortage > 0.001) {
                $direction = 'take_from_karigar';
            } elseif ($excessOrShortage < -0.001) {
                $direction = 'give_karigar';
            }

            $nextId = (KarigarGoldSettlement::max('id') ?? 0) + 1;
            $settlementNo = 'KGS-'.date('Ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);

            $settlement = KarigarGoldSettlement::create([
                'settlement_no' => $settlementNo,
                'karigar_id' => $lockedJob->karigar_id,
                'karigar_job_id' => $lockedJob->id,
                'settlement_date' => $validated['settlement_date'],
                'issued_fine_wt' => $preview['issued_fine_wt'],
                'finished_fine_wt' => $preview['finished_fine_wt'],
                'unused_fine_wt' => $preview['unused_fine_wt'],
                'scrap_fine_wt' => $preview['scrap_fine_wt'],
                'actual_gold_loss' => $preview['actual_gold_loss'],
                'agreed_wastage_wt' => $agreedWastage,
                'excess_or_shortage_wt' => $excessOrShortage,
                'direction' => $direction,
                'cd_purity' => $cdPurity,
                'cd_wt' => $cdWt,
                'cash_equivalent' => round((float) ($validated['cash_equivalent'] ?? 0), 2),
                'settlement_mode' => $validated['settlement_mode'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $lockedJob->update(['gold_settled' => true]);

            if (abs($excessOrShortage) > 0.001 || (float) ($validated['cash_equivalent'] ?? 0) > 0) {
                KarigarLedgerEntry::create([
                    'karigar_id' => $lockedJob->karigar_id,
                    'karigar_job_id' => $lockedJob->id,
                    'entry_type' => 'gold_settlement',
                    'metal' => $lockedJob->items->first()?->metal ?? 'Gold',
                    'gross_wt' => $cdWt,
                    'fine_wt' => abs($excessOrShortage),
                    'cash_amount' => round((float) ($validated['cash_equivalent'] ?? 0), 2),
                    'direction' => $direction === 'take_from_karigar' ? 'credit' : 'debit',
                    'entry_date' => $validated['settlement_date'],
                    'unique_key' => "gold_settlement_{$settlement->id}",
                    'remarks' => "Gold Settlement {$settlementNo} ({$direction})",
                ]);
            }

            AuditLog::create([
                'action' => 'karigar_gold_settled',
                'auditable_type' => KarigarGoldSettlement::class,
                'auditable_id' => $settlement->id,
                'payload' => ['settlement_no' => $settlementNo, 'job_no' => $lockedJob->job_no],
            ]);

            return $settlement;
        });
    }

    public function nextVoucherNumber(): string
    {
        $settingService = app(KarigarSettingService::class);
        $setting = $settingService->getSettings();
        $cfg = $setting->numbering_config['voucher'] ?? KarigarSettingService::DEFAULT_NUMBERING['voucher'];
        $seq = max((int) ($cfg['next_seq'] ?? 1), ((int) (KarigarAdvanceVoucher::withTrashed()->max('id') ?? 0)) + 1);

        do {
            $no = $settingService->formatDocumentNumber('voucher', $setting, $seq);
            $seq++;
        } while (KarigarAdvanceVoucher::withTrashed()->where('voucher_no', $no)->exists());

        return $no;
    }

    public function nextRecoveryNumber(): string
    {
        $settingService = app(KarigarSettingService::class);
        $setting = $settingService->getSettings();
        $cfg = $setting->numbering_config['recovery'] ?? KarigarSettingService::DEFAULT_NUMBERING['recovery'];
        $seq = max((int) ($cfg['next_seq'] ?? 1), ((int) (KarigarAdvanceRecovery::max('id') ?? 0)) + 1);

        do {
            $no = $settingService->formatDocumentNumber('recovery', $setting, $seq);
            $seq++;
        } while (KarigarAdvanceRecovery::where('recovery_no', $no)->exists());

        return $no;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAdvanceLedgerDashboard(array $filters = []): array
    {
        $query = KarigarAdvanceVoucher::with(['karigar', 'job', 'bankAccount', 'recoveries'])
            ->latest('id');

        if (! empty($filters['karigar_id'])) {
            $query->where('karigar_id', (int) $filters['karigar_id']);
        }
        if (! empty($filters['voucher_type']) && $filters['voucher_type'] !== 'all') {
            $query->where('voucher_type', $filters['voucher_type']);
        }
        if (! empty($filters['recovery_status']) && $filters['recovery_status'] !== 'all') {
            $query->where('recovery_status', $filters['recovery_status']);
        }
        if (! empty($filters['from_date'])) {
            $query->whereDate('voucher_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('voucher_no', 'like', "%{$search}%")
                    ->orWhere('narration', 'like', "%{$search}%")
                    ->orWhereHas('karigar', fn ($kq) => $kq->where('name', 'like', "%{$search}%"));
            });
        }

        $all = (clone $query)->get();
        $totalIssued = round((float) $all->sum('amount'), 2);
        $totalRecovered = round((float) $all->sum('recovered_amount'), 2);
        $totalOutstanding = max(0.0, round($totalIssued - $totalRecovered, 2));
        $emergencyOutstanding = round((float) $all->where('voucher_type', 'emergency_fund')->sum('outstanding_amount'), 2);

        return [
            'summary' => [
                'total_issued' => $totalIssued,
                'total_recovered' => $totalRecovered,
                'total_outstanding' => $totalOutstanding,
                'emergency_outstanding' => $emergencyOutstanding,
            ],
            'vouchers' => $query->paginate(15),
        ];
    }

    public function createAdvanceVoucher(array $validated): KarigarAdvanceVoucher
    {
        return DB::transaction(function () use ($validated) {
            $amount = round((float) $validated['amount'], 2);

            $voucher = KarigarAdvanceVoucher::create([
                'voucher_no' => $this->nextVoucherNumber(),
                'karigar_id' => (int) $validated['karigar_id'],
                'karigar_job_id' => ! empty($validated['karigar_job_id']) ? (int) $validated['karigar_job_id'] : null,
                'voucher_date' => $validated['voucher_date'],
                'voucher_type' => $validated['voucher_type'],
                'amount' => $amount,
                'recovered_amount' => 0,
                'outstanding_amount' => $amount,
                'recovery_status' => 'pending',
                'payment_mode' => $validated['payment_mode'],
                'bank_account_id' => $validated['bank_account_id'] ?? null,
                'payment_reference' => $validated['payment_reference'] ?? null,
                'narration' => trim((string) $validated['narration']),
            ]);

            KarigarLedgerEntry::create([
                'karigar_id' => $voucher->karigar_id,
                'karigar_job_id' => $voucher->karigar_job_id,
                'entry_type' => $voucher->voucher_type,
                'cash_amount' => $amount,
                'direction' => 'debit',
                'entry_date' => $validated['voucher_date'],
                'unique_key' => "advance_voucher_{$voucher->id}",
                'remarks' => "{$voucher->voucher_no}: {$voucher->narration}",
            ]);

            return $voucher->load(['karigar', 'job', 'recoveries']);
        });
    }

    public function recoverAdvanceVoucher(KarigarAdvanceVoucher $voucher, array $validated): KarigarAdvanceRecovery
    {
        return DB::transaction(function () use ($voucher, $validated) {
            $locked = KarigarAdvanceVoucher::where('id', $voucher->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) $validated['amount'], 2);

            if ((float) $locked->outstanding_amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'This voucher is already cleared.',
                ]);
            }

            if ($amount <= 0 || $amount > (float) $locked->outstanding_amount) {
                throw ValidationException::withMessages([
                    'amount' => "Recovery amount ({$amount}) exceeds outstanding balance ({$locked->outstanding_amount}).",
                ]);
            }

            $jobId = ! empty($validated['karigar_job_id']) ? (int) $validated['karigar_job_id'] : $locked->karigar_job_id;
            if ($validated['recovery_method'] === 'labour_deduction' && $jobId) {
                $job = KarigarJob::where('id', $jobId)->lockForUpdate()->first();
                if ($job) {
                    $payable = max(0.0, round((float) $job->total_labour_amount + (float) $job->other_charges - (float) $job->labour_paid_amount, 2));
                    if ($payable > 0 && $amount > $payable) {
                        throw ValidationException::withMessages([
                            'amount' => "Labour deduction ({$amount}) exceeds available payable labour (₹{$payable}).",
                        ]);
                    }
                }
            }

            $recovery = KarigarAdvanceRecovery::create([
                'recovery_no' => $this->nextRecoveryNumber(),
                'karigar_advance_voucher_id' => $locked->id,
                'karigar_id' => $locked->karigar_id,
                'karigar_job_id' => $jobId,
                'recovery_date' => $validated['recovery_date'],
                'amount' => $amount,
                'recovery_method' => $validated['recovery_method'],
                'payment_mode' => $validated['payment_mode'] ?? ($validated['recovery_method'] === 'bank' ? 'Bank' : 'Cash'),
                'bank_account_id' => $validated['bank_account_id'] ?? null,
                'reference_no' => $validated['reference_no'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $newRecovered = round((float) $locked->recovered_amount + $amount, 2);
            $newOutstanding = max(0.0, round((float) $locked->amount - $newRecovered, 2));
            $status = $newOutstanding <= 0.001 ? 'recovered' : 'partial';

            $locked->update([
                'recovered_amount' => $newRecovered,
                'outstanding_amount' => $newOutstanding,
                'recovery_status' => $status,
            ]);

            KarigarLedgerEntry::create([
                'karigar_id' => $locked->karigar_id,
                'karigar_job_id' => $recovery->karigar_job_id,
                'entry_type' => 'advance_recovery',
                'cash_amount' => $amount,
                'direction' => 'credit',
                'entry_date' => $validated['recovery_date'],
                'unique_key' => "advance_recovery_{$recovery->id}",
                'remarks' => "Recovery against {$locked->voucher_no} ({$validated['recovery_method']})",
            ]);

            return $recovery;
        });
    }

    public function getLabourSettlementPreview(KarigarJob $job): array
    {
        $job->load(['karigar', 'items', 'labourPayments']);
        $totalLabour = round((float) $job->total_labour_amount, 2);
        $otherCharges = round((float) $job->other_charges, 2);
        $previouslyPaid = round((float) $job->labour_paid_amount, 2);
        $remainingPayable = max(0.0, round(($totalLabour + $otherCharges) - $previouslyPaid, 2));

        $openVouchers = KarigarAdvanceVoucher::where('karigar_id', $job->karigar_id)
            ->where('outstanding_amount', '>', 0)
            ->orderBy('voucher_date')
            ->get();

        return [
            'job' => $job,
            'total_labour' => $totalLabour,
            'other_charges' => $otherCharges,
            'previously_paid' => $previouslyPaid,
            'remaining_payable' => $remainingPayable,
            'open_vouchers' => $openVouchers,
            'payments' => $job->labourPayments,
        ];
    }

    public function settleLabour(KarigarJob $job, array $validated): KarigarLabourPayment
    {
        return DB::transaction(function () use ($job, $validated) {
            $lockedJob = KarigarJob::where('id', $job->id)->lockForUpdate()->firstOrFail();

            $totalLabour = round((float) $validated['total_labour'], 2);
            $otherCharges = round((float) ($validated['other_charges'] ?? 0), 2);
            $advRecovery = round((float) ($validated['advance_recovery'] ?? 0), 2);
            $paidAmount = round((float) $validated['paid_amount'], 2);

            $grossPayable = round($totalLabour + $otherCharges - (float) $lockedJob->labour_paid_amount, 2);
            if (($advRecovery + $paidAmount) > ($grossPayable + 0.01)) {
                throw ValidationException::withMessages([
                    'paid_amount' => "Total settlement (Recovery + Paid) cannot exceed remaining payable (₹{$grossPayable}).",
                ]);
            }

            if ($advRecovery > 0) {
                if (empty($validated['voucher_id'])) {
                    throw ValidationException::withMessages([
                        'voucher_id' => 'Select an advance voucher to deduct advance recovery.',
                    ]);
                }
                $voucher = KarigarAdvanceVoucher::findOrFail((int) $validated['voucher_id']);
                $this->recoverAdvanceVoucher($voucher, [
                    'recovery_date' => $validated['payment_date'],
                    'amount' => $advRecovery,
                    'recovery_method' => 'labour_deduction',
                    'karigar_job_id' => $lockedJob->id,
                    'remarks' => "Deducted in labour settlement for {$lockedJob->job_no}",
                ]);
            }

            $nextId = (KarigarLabourPayment::max('id') ?? 0) + 1;
            $paymentNo = 'KLP-'.date('Ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);

            $payment = KarigarLabourPayment::create([
                'payment_no' => $paymentNo,
                'karigar_id' => $lockedJob->karigar_id,
                'karigar_job_id' => $lockedJob->id,
                'payment_date' => $validated['payment_date'],
                'calc_basis' => $validated['calc_basis'],
                'total_labour' => $totalLabour,
                'other_charges' => $otherCharges,
                'advance_recovery' => $advRecovery,
                'net_payable' => max(0.0, round($grossPayable - $advRecovery, 2)),
                'paid_amount' => $paidAmount,
                'payment_mode' => $validated['payment_mode'],
                'bank_account_id' => $validated['bank_account_id'] ?? null,
                'reference_no' => $validated['reference_no'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $newPaidTotal = round((float) $lockedJob->labour_paid_amount + $advRecovery + $paidAmount, 2);
            $isSettled = $newPaidTotal >= ($totalLabour + $otherCharges - 0.01);

            $lockedJob->update([
                'total_labour_amount' => $totalLabour,
                'other_charges' => $otherCharges,
                'labour_paid_amount' => $newPaidTotal,
                'labour_settled' => $isSettled,
            ]);

            if ($paidAmount > 0) {
                KarigarLedgerEntry::create([
                    'karigar_id' => $lockedJob->karigar_id,
                    'karigar_job_id' => $lockedJob->id,
                    'entry_type' => 'labour_payment',
                    'cash_amount' => $paidAmount,
                    'direction' => 'credit',
                    'entry_date' => $validated['payment_date'],
                    'unique_key' => "labour_payment_{$payment->id}",
                    'remarks' => "Labour Payment {$paymentNo}",
                ]);
            }

            return $payment;
        });
    }

    public function getKarigarAccount(Karigar $karigar, array $filters = []): array
    {
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? ($filters['till_date'] ?? null);

        $jobsQuery = KarigarJob::with(['items', 'order'])
            ->where('karigar_id', $karigar->id)
            ->latest('id');
        if ($fromDate) {
            $jobsQuery->whereDate('issue_date', '>=', $fromDate);
        }
        if ($toDate) {
            $jobsQuery->whereDate('issue_date', '<=', $toDate);
        }

        $settlementsQuery = KarigarGoldSettlement::with('job')
            ->where('karigar_id', $karigar->id)
            ->latest('settlement_date');
        if ($fromDate) {
            $settlementsQuery->whereDate('settlement_date', '>=', $fromDate);
        }
        if ($toDate) {
            $settlementsQuery->whereDate('settlement_date', '<=', $toDate);
        }

        $vouchersQuery = KarigarAdvanceVoucher::with(['job', 'recoveries'])
            ->where('karigar_id', $karigar->id)
            ->latest('voucher_date');
        if ($fromDate) {
            $vouchersQuery->whereDate('voucher_date', '>=', $fromDate);
        }
        if ($toDate) {
            $vouchersQuery->whereDate('voucher_date', '<=', $toDate);
        }

        $ledgerQuery = KarigarLedgerEntry::where('karigar_id', $karigar->id);
        if ($toDate) {
            $ledgerQuery->whereDate('entry_date', '<=', $toDate);
        }

        $goldIssued = (float) (clone $ledgerQuery)->where('metal', 'Gold')->where('direction', 'debit')->sum('fine_wt');
        $goldReturned = (float) (clone $ledgerQuery)->where('metal', 'Gold')->where('direction', 'credit')->sum('fine_wt');
        $silverIssued = (float) (clone $ledgerQuery)->where('metal', 'Silver')->where('direction', 'debit')->sum('fine_wt');
        $silverReturned = (float) (clone $ledgerQuery)->where('metal', 'Silver')->where('direction', 'credit')->sum('fine_wt');

        $vouchers = $vouchersQuery->get();

        return [
            'karigar' => $karigar,
            'job_history' => $jobsQuery->get(),
            'gold_settlements' => $settlementsQuery->get(),
            'gold_summary' => [
                'gold_issued' => round($goldIssued, 3),
                'gold_returned' => round($goldReturned, 3),
                'gold_balance' => round($goldIssued - $goldReturned, 3),
                'silver_issued' => round($silverIssued, 3),
                'silver_returned' => round($silverReturned, 3),
                'silver_balance' => round($silverIssued - $silverReturned, 3),
            ],
            'advance_vouchers' => $vouchers,
            'advance_summary' => [
                'total_issued' => round((float) $vouchers->sum('amount'), 2),
                'total_recovered' => round((float) $vouchers->sum('recovered_amount'), 2),
                'total_outstanding' => round((float) $vouchers->sum('outstanding_amount'), 2),
                'emergency_outstanding' => round((float) $vouchers->where('voucher_type', 'emergency_fund')->sum('outstanding_amount'), 2),
            ],
        ];
    }

    public function getReportData(string $reportType, array $filters = []): array
    {
        $from = $filters['from_date'] ?? null;
        $to = $filters['to_date'] ?? ($filters['till_date'] ?? null);
        $karigarId = ! empty($filters['karigar_id']) ? (int) $filters['karigar_id'] : null;
        $metal = $filters['metal'] ?? null;

        return match ($reportType) {
            'issued_material' => [
                'title' => 'Issued Material Report',
                'rows' => KarigarJob::with(['karigar', 'items'])
                    ->when($karigarId, fn ($q) => $q->where('karigar_id', $karigarId))
                    ->when($from, fn ($q) => $q->whereDate('issue_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('issue_date', '<=', $to))
                    ->when($metal, fn ($q) => $q->whereHas('items', fn ($iq) => $iq->where('metal', $metal)))
                    ->latest('id')->get(),
            ],
            'received_material' => [
                'title' => 'Received Material Report',
                'rows' => KarigarWorkReceipt::with(['karigarJob.karigar'])
                    ->when($karigarId, fn ($q) => $q->whereHas('karigarJob', fn ($jq) => $jq->where('karigar_id', $karigarId)))
                    ->when($from, fn ($q) => $q->whereDate('receipt_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('receipt_date', '<=', $to))
                    ->latest('id')->get(),
            ],
            'pending_work' => [
                'title' => 'Pending Work Report',
                'rows' => KarigarJob::with(['karigar', 'items'])
                    ->whereColumn('received_qty', '<', 'assigned_qty')
                    ->when($karigarId, fn ($q) => $q->where('karigar_id', $karigarId))
                    ->latest('id')->get(),
            ],
            'gold_settlement', 'loss_wastage' => [
                'title' => $reportType === 'loss_wastage' ? 'Actual Loss & Wastage Report' : 'Gold Settlement Report',
                'rows' => KarigarGoldSettlement::with(['karigar', 'job'])
                    ->when($karigarId, fn ($q) => $q->where('karigar_id', $karigarId))
                    ->when($from, fn ($q) => $q->whereDate('settlement_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('settlement_date', '<=', $to))
                    ->latest('id')->get(),
            ],
            'advance_vouchers', 'emergency_fund', 'outstanding_advance' => [
                'title' => match ($reportType) {
                    'emergency_fund' => 'Emergency Fund Report',
                    'outstanding_advance' => 'Outstanding Advance Report',
                    default => 'Advance Voucher Report',
                },
                'rows' => KarigarAdvanceVoucher::with(['karigar', 'job'])
                    ->when($karigarId, fn ($q) => $q->where('karigar_id', $karigarId))
                    ->when($reportType === 'emergency_fund', fn ($q) => $q->where('voucher_type', 'emergency_fund'))
                    ->when($reportType === 'outstanding_advance', fn ($q) => $q->where('outstanding_amount', '>', 0))
                    ->when($from, fn ($q) => $q->whereDate('voucher_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('voucher_date', '<=', $to))
                    ->latest('id')->get(),
            ],
            'labour_payments' => [
                'title' => 'Labour Payment Report',
                'rows' => KarigarLabourPayment::with(['karigar', 'job'])
                    ->when($karigarId, fn ($q) => $q->where('karigar_id', $karigarId))
                    ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
                    ->latest('id')->get(),
            ],
            default => [
                'title' => 'Karigar-wise Job Summary',
                'rows' => Karigar::withCount('jobs')->with('jobs')->orderBy('name')->get(),
            ],
        };
    }

    /**
     * Build the read-only Karigar-Wise Work & Ledger Report.
     *
     * @return array<string, mixed>
     */
    public function getKarigarWiseWorkAndLedgerReport(array $filters = []): array
    {
        $viewMode = $filters['view_mode'] ?? 'till_date';
        $asOfDate = $filters['as_of_date'] ?? null;
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;
        $karigarId = ! empty($filters['karigar_id']) ? (int) $filters['karigar_id'] : null;
        $search = trim((string) ($filters['search'] ?? ''));

        $karigarQuery = Karigar::where('is_active', true)->orderBy('name');
        if ($karigarId) {
            $karigarQuery->where('id', $karigarId);
        }
        if ($search !== '') {
            $karigarQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        $karigars = $karigarQuery->get();
        $karigarIds = $karigars->pluck('id')->all();

        $jobsQuery = KarigarJob::with(['items', 'workReceipts'])
            ->whereIn('karigar_id', $karigarIds);
        $settlementsQuery = KarigarGoldSettlement::whereIn('karigar_id', $karigarIds);
        $vouchersQuery = KarigarAdvanceVoucher::with(['recoveries'])->whereIn('karigar_id', $karigarIds);

        if ($viewMode === 'as_of_date' && $asOfDate) {
            $jobsQuery->whereDate('issue_date', '<=', $asOfDate);
            $settlementsQuery->whereDate('settlement_date', '<=', $asOfDate);
            $vouchersQuery->whereDate('voucher_date', '<=', $asOfDate);
        } elseif ($viewMode === 'date_range') {
            if ($fromDate) {
                $jobsQuery->whereDate('issue_date', '>=', $fromDate);
                $settlementsQuery->whereDate('settlement_date', '>=', $fromDate);
                $vouchersQuery->whereDate('voucher_date', '>=', $fromDate);
            }
            if ($toDate) {
                $jobsQuery->whereDate('issue_date', '<=', $toDate);
                $settlementsQuery->whereDate('settlement_date', '<=', $toDate);
                $vouchersQuery->whereDate('voucher_date', '<=', $toDate);
            }
        }

        $jobsByKarigar = $jobsQuery->get()->groupBy('karigar_id');
        $settlementsByKarigar = $settlementsQuery->get()->groupBy('karigar_id');
        $vouchersByKarigar = $vouchersQuery->get()->groupBy('karigar_id');

        $rows = [];
        $totals = [
            'jobs_total' => 0,
            'jobs_open' => 0,
            'jobs_done' => 0,
            'pcs_issued' => 0,
            'pcs_received' => 0,
            'pcs_pending' => 0,
            'issued_cd' => 0.0,
            'received_cd' => 0.0,
            'pending_cd' => 0.0,
            'settled_give' => 0.0,
            'settled_take' => 0.0,
            'advance_issued' => 0.0,
            'advance_recovered' => 0.0,
            'advance_outstanding' => 0.0,
        ];

        foreach ($karigars as $k) {
            $kJobs = $jobsByKarigar->get($k->id, collect());
            $kSettles = $settlementsByKarigar->get($k->id, collect());
            $kVouchers = $vouchersByKarigar->get($k->id, collect());

            $doneJobs = $kJobs->filter(fn ($j) => $j->status === 'completed' || $j->gold_settled)->count();
            $totJobs = $kJobs->count();
            $openJobs = max(0, $totJobs - $doneJobs);

            $pcsIss = (int) $kJobs->sum('assigned_qty');
            $pcsRec = (int) $kJobs->sum('received_qty');
            $pcsPend = max(0, $pcsIss - $pcsRec);

            $issuedCd = 0.0;
            $receivedCd = 0.0;
            $pendingCd = 0.0;

            foreach ($kJobs as $job) {
                $jobIssuedCd = (float) $job->items->sum(function ($it) {
                    if ((float) $it->cd_wt > 0) {
                        return (float) $it->cd_wt;
                    }
                    $cp = (float) ($it->cd_purity ?: 99.5);

                    return $cp > 0 ? round(((float) $it->fine_wt * 100) / $cp, 3) : (float) $it->fine_wt;
                });
                $issuedCd += $jobIssuedCd;

                $receipts = $job->workReceipts;
                if ($viewMode === 'as_of_date' && $asOfDate) {
                    $receipts = $receipts->filter(fn ($r) => $r->receipt_date && $r->receipt_date->toDateString() <= $asOfDate);
                } elseif ($viewMode === 'date_range') {
                    if ($fromDate) {
                        $receipts = $receipts->filter(fn ($r) => $r->receipt_date && $r->receipt_date->toDateString() >= $fromDate);
                    }
                    if ($toDate) {
                        $receipts = $receipts->filter(fn ($r) => $r->receipt_date && $r->receipt_date->toDateString() <= $toDate);
                    }
                }

                $rcvFine = (float) $receipts->sum('fine_wt')
                    + (float) $receipts->sum('unused_metal_fine')
                    + (float) $receipts->sum('scrap_fine');
                $cdPur = (float) ($job->items->first()?->cd_purity ?: 99.5);
                $jobRcvCd = $cdPur > 0 ? round(($rcvFine * 100) / $cdPur, 3) : $rcvFine;
                $receivedCd += $jobRcvCd;

                if ($job->status !== 'completed' && ! $job->gold_settled) {
                    $jobIssuedFine = (float) $job->items->sum('fine_wt');
                    $remFine = max(0.0, round($jobIssuedFine - $rcvFine, 3));
                    $pendingCd += $cdPur > 0 ? round(($remFine * 100) / $cdPur, 3) : $remFine;
                }
            }

            $settledGive = round((float) $kSettles->where('direction', 'give_karigar')->sum('cd_wt'), 3);
            $settledTake = round((float) $kSettles->where('direction', 'take_from_karigar')->sum('cd_wt'), 3);

            $advIss = round((float) $kVouchers->sum('amount'), 2);
            $advRec = 0.0;
            foreach ($kVouchers as $v) {
                $recs = $v->recoveries;
                if ($viewMode === 'as_of_date' && $asOfDate) {
                    $recs = $recs->filter(fn ($r) => $r->recovery_date && $r->recovery_date->toDateString() <= $asOfDate);
                } elseif ($viewMode === 'date_range') {
                    if ($fromDate) {
                        $recs = $recs->filter(fn ($r) => $r->recovery_date && $r->recovery_date->toDateString() >= $fromDate);
                    }
                    if ($toDate) {
                        $recs = $recs->filter(fn ($r) => $r->recovery_date && $r->recovery_date->toDateString() <= $toDate);
                    }
                }
                $advRec += (float) $recs->sum('amount');
            }
            $advRec = round($advRec, 2);
            $advOut = max(0.0, round($advIss - $advRec, 2));

            $words = preg_split('/\s+/', trim((string) $k->name)) ?: ['K'];
            $initials = strtoupper(substr($words[0], 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0], 1, 1)));

            $row = [
                'karigar_id' => $k->id,
                'karigar_code' => 'KAR'.str_pad((string) $k->id, 3, '0', STR_PAD_LEFT),
                'initials' => $initials,
                'name' => $k->name,
                'phone' => $k->phone,
                'jobs_total' => $totJobs,
                'jobs_open' => $openJobs,
                'jobs_done' => $doneJobs,
                'pcs_issued' => $pcsIss,
                'pcs_received' => $pcsRec,
                'pcs_pending' => $pcsPend,
                'issued_cd' => round($issuedCd, 3),
                'received_cd' => round($receivedCd, 3),
                'pending_cd' => round($pendingCd, 3),
                'settled_give' => $settledGive,
                'settled_take' => $settledTake,
                'advance_issued' => $advIss,
                'advance_recovered' => $advRec,
                'advance_outstanding' => $advOut,
            ];
            $rows[] = $row;

            $totals['jobs_total'] += $totJobs;
            $totals['jobs_open'] += $openJobs;
            $totals['jobs_done'] += $doneJobs;
            $totals['pcs_issued'] += $pcsIss;
            $totals['pcs_received'] += $pcsRec;
            $totals['pcs_pending'] += $pcsPend;
            $totals['issued_cd'] = round($totals['issued_cd'] + $row['issued_cd'], 3);
            $totals['received_cd'] = round($totals['received_cd'] + $row['received_cd'], 3);
            $totals['pending_cd'] = round($totals['pending_cd'] + $row['pending_cd'], 3);
            $totals['settled_give'] = round($totals['settled_give'] + $settledGive, 3);
            $totals['settled_take'] = round($totals['settled_take'] + $settledTake, 3);
            $totals['advance_issued'] = round($totals['advance_issued'] + $advIss, 2);
            $totals['advance_recovered'] = round($totals['advance_recovered'] + $advRec, 2);
            $totals['advance_outstanding'] = round($totals['advance_outstanding'] + $advOut, 2);
        }

        return [
            'view_mode' => $viewMode,
            'rows' => $rows,
            'totals' => $totals,
            'karigar_count' => count($rows),
        ];
    }
}
