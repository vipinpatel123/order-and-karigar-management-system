<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\KarigarAdvanceRecovery;
use App\Models\KarigarAdvanceVoucher;
use App\Models\KarigarGoldSettlement;
use App\Models\KarigarJob;
use App\Models\KarigarSetting;
use App\Models\KarigarWorkReceipt;
use App\Models\OrderSetting;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class KarigarSettingService
{
    public const DEFAULT_NUMBERING = [
        'job' => ['prefix' => 'KW', 'separator' => '-', 'padding' => 4, 'next_seq' => 1, 'use_fy' => false, 'fy_format' => 'full'],
        'voucher' => ['prefix' => 'KAV', 'separator' => '-', 'padding' => 4, 'next_seq' => 1, 'use_fy' => false, 'fy_format' => 'full'],
        'recovery' => ['prefix' => 'KAR', 'separator' => '-', 'padding' => 4, 'next_seq' => 1, 'use_fy' => false, 'fy_format' => 'full'],
        'receipt' => ['prefix' => 'KWR', 'separator' => '-', 'padding' => 4, 'next_seq' => 1, 'use_fy' => false, 'fy_format' => 'full'],
        'settlement' => ['prefix' => 'KGS', 'separator' => '-', 'padding' => 4, 'next_seq' => 1, 'use_fy' => false, 'fy_format' => 'full'],
    ];

    public const DOCUMENT_TYPES = [
        'work_issue_slip' => 'Karigar Work Issue Slip',
        'work_receipt_slip' => 'Work Receipt Slip',
        'gold_settlement_statement' => 'Gold Settlement Statement',
        'labour_settlement_receipt' => 'Labour Settlement Receipt',
        'advance_voucher' => 'Advance & Emergency Voucher',
        'recovery_receipt' => 'Recovery Receipt',
        'account_statement' => 'Karigar Account Statement',
        'karigar_report' => 'Karigar Report',
    ];

    public const PRINT_FIELDS = [
        'shop_name' => 'Shop Name',
        'shop_logo' => 'Shop Logo',
        'shop_address' => 'Shop Address',
        'karigar_name_mobile' => 'Karigar Name & Mobile',
        'job_no_date' => 'Job Number & Date',
        'item_details' => 'Item Details',
        'pcs' => 'PCS',
        'gross_wt' => 'Gross Weight',
        'less_wt' => 'Less Weight',
        'stone_wt' => 'Stone Weight',
        'net_wt' => 'Net Weight',
        'tunch' => 'Tunch',
        'wastage' => 'Wastage',
        'fine_wt' => 'Fine Weight',
        'cd_purity' => 'CD Purity',
        'cd_wt' => 'CD Weight',
        'gold_settlement_balance' => 'Gold Settlement Balance',
        'advance_amount' => 'Advance Amount',
        'remarks' => 'Remarks',
        'terms_conditions' => 'Terms & Conditions',
        'signature' => 'Signature',
    ];

    public function getSettings(): KarigarSetting
    {
        $existing = KarigarSetting::first();
        if ($existing) {
            return $existing;
        }

        $orderSetting = OrderSetting::first();
        $company = config('company');

        $numbering = self::DEFAULT_NUMBERING;
        $numbering['job']['next_seq'] = ((int) (KarigarJob::withTrashed()->max('id') ?? 0)) + 1;
        $numbering['voucher']['next_seq'] = ((int) (KarigarAdvanceVoucher::withTrashed()->max('id') ?? 0)) + 1;
        $numbering['recovery']['next_seq'] = ((int) (KarigarAdvanceRecovery::max('id') ?? 0)) + 1;
        $numbering['receipt']['next_seq'] = ((int) (KarigarWorkReceipt::max('id') ?? 0)) + 1;
        $numbering['settlement']['next_seq'] = ((int) (KarigarGoldSettlement::max('id') ?? 0)) + 1;

        $printFormats = array_fill_keys(array_keys(self::DOCUMENT_TYPES), 'a4_portrait');
        $printFields = array_fill_keys(array_keys(self::PRINT_FIELDS), true);

        return KarigarSetting::create([
            'default_metal' => 'Gold',
            'default_stock_source' => 'bullion',
            'default_delivery_days' => 7,
            'deduct_shop_stock_default' => false,
            'show_karigar_mobile' => true,
            'enable_order_linking' => true,
            'default_work_jobs_view' => 'table',
            'default_per_page' => 10,
            'default_cd_purity' => 99.50,
            'default_tunch_pct' => 91.67,
            'default_wastage_pct' => 0.00,
            'weight_precision' => 3,
            'default_settlement_cd_purity' => 99.50,
            'show_gold_formulas' => true,
            'display_actual_gold_loss' => true,
            'display_agreed_wastage' => true,
            'display_gold_give_take' => true,
            'numbering_config' => $numbering,
            'print_formats' => $printFormats,
            'print_fields' => $printFields,
            'shop_name' => $orderSetting?->shop_name ?? ($company['name'] ?? 'JUST UDHARI JEWELLERS'),
            'shop_address' => $orderSetting?->shop_address ?? ($company['address'] ?? ''),
            'shop_phone' => $orderSetting?->shop_phone ?? ($company['phone'] ?? ''),
            'shop_tagline' => $orderSetting?->shop_tagline ?? '',
            'watermark_opacity' => 6,
            'default_advance_type' => 'regular_advance',
            'default_payment_mode' => 'Cash',
            'default_recovery_method' => 'cash',
            'show_voucher_recovery_history' => true,
            'show_outstanding_advance' => true,
            'show_gold_settlement_balance' => true,
            'show_labour_settlement_details' => true,
            'require_settlement_remarks' => false,
            'terms_work_issue' => "1. Issued gold must be accounted for with finished jewellery, unused metal, or scrap.\n2. Expected delivery dates must be strictly followed.",
            'terms_work_receipt' => "1. All weights are verified at receipt.\n2. Stone and less weights are checked before settlement.",
            'terms_gold_settlement' => "1. Actual loss and agreed wastage are settled in selected CD purity.\n2. Gold and rupee ledgers are maintained separately.",
            'terms_advance_voucher' => "1. Advances are recoverable via direct repayment or labour settlement deduction.\n2. Emergency funds require valid narration.",
        ]);
    }

    public function verifyMpin(string $mpin): void
    {
        $orderSetting = OrderSetting::first();
        if ($orderSetting && $orderSetting->security_mpin_hash) {
            if (! Hash::check($mpin, $orderSetting->security_mpin_hash)) {
                throw ValidationException::withMessages([
                    'security_mpin' => 'Incorrect Security MPIN. Please try again.',
                ]);
            }

            return;
        }

        if (! preg_match('/^\d{4}$/', $mpin)) {
            throw ValidationException::withMessages([
                'security_mpin' => 'Please enter a valid 4-digit Security MPIN.',
            ]);
        }

        if ($orderSetting) {
            $orderSetting->update(['security_mpin_hash' => Hash::make($mpin)]);
        }
    }

    public function updateSettings(array $validated, Request $request): KarigarSetting
    {
        $uploadedPaths = [];

        try {
            return DB::transaction(function () use ($validated, $request, &$uploadedPaths) {
                $setting = $this->getSettings();
                $locked = KarigarSetting::where('id', $setting->id)->lockForUpdate()->firstOrFail();

                $this->verifyMpin((string) ($validated['security_mpin'] ?? ''));

                $logoPath = $this->handleImageField($request, $validated, 'logo', $locked->logo_path, $uploadedPaths);
                $sigPath = $this->handleImageField($request, $validated, 'signature', $locked->signature_path, $uploadedPaths);
                $sealPath = $this->handleImageField($request, $validated, 'seal', $locked->seal_path, $uploadedPaths);

                $currentNumbering = $locked->numbering_config ?? self::DEFAULT_NUMBERING;
                $padding = max(2, min(8, (int) ($validated['number_padding'] ?? 4)));
                foreach (['job' => 'job_prefix', 'voucher' => 'voucher_prefix', 'recovery' => 'recovery_prefix'] as $nKey => $pField) {
                    $cur = $currentNumbering[$nKey] ?? self::DEFAULT_NUMBERING[$nKey];
                    $currentNumbering[$nKey] = [
                        'prefix' => strtoupper(trim((string) ($validated[$pField] ?? $cur['prefix']))),
                        'separator' => $cur['separator'] ?? '-',
                        'padding' => $padding,
                        'next_seq' => max(1, (int) ($cur['next_seq'] ?? 1)),
                        'use_fy' => false,
                        'fy_format' => 'full',
                    ];
                }

                $printFormats = $locked->print_formats ?? [];
                foreach (array_keys(self::DOCUMENT_TYPES) as $docKey) {
                    $fmt = $validated['print_formats'][$docKey] ?? $printFormats[$docKey] ?? 'a4_portrait';
                    $printFormats[$docKey] = in_array($fmt, ['a4_portrait', 'thermal_80mm'], true) ? $fmt : 'a4_portrait';
                }

                $printFields = $locked->print_fields ?? array_fill_keys(array_keys(self::PRINT_FIELDS), true);
                foreach (['shop_logo', 'karigar_name_mobile', 'remarks', 'signature', 'terms_conditions'] as $fKey) {
                    $printFields[$fKey] = ! empty($validated['print_fields'][$fKey]);
                }

                $locked->update([
                    'default_stock_source' => $validated['default_stock_source'] ?? $locked->default_stock_source,
                    'default_delivery_days' => (int) ($validated['default_delivery_days'] ?? $locked->default_delivery_days),
                    'deduct_shop_stock_default' => ! empty($validated['deduct_shop_stock_default']),
                    'default_cd_purity' => (float) ($validated['default_cd_purity'] ?? $locked->default_cd_purity),
                    'numbering_config' => $currentNumbering,
                    'print_formats' => $printFormats,
                    'print_fields' => $printFields,
                    'logo_path' => $logoPath,
                    'signature_path' => $sigPath,
                    'seal_path' => $sealPath,
                    'terms_work_issue' => $validated['terms_work_issue'] ?? $locked->terms_work_issue,
                ]);

                return $locked->fresh();
            });
        } catch (\Throwable $e) {
            foreach ($uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }
    }

    public function resetToDefault(string $mpin): KarigarSetting
    {
        return DB::transaction(function () use ($mpin) {
            $this->verifyMpin($mpin);
            $setting = $this->getSettings();
            $setting->delete();

            return $this->getSettings();
        });
    }

    public function formatDocumentNumber(string $type, ?KarigarSetting $setting = null, ?int $overrideSeq = null): string
    {
        $setting ??= $this->getSettings();
        $cfg = $setting->numbering_config[$type] ?? self::DEFAULT_NUMBERING[$type] ?? ['prefix' => 'KW', 'separator' => '-', 'padding' => 4, 'next_seq' => 1, 'use_fy' => false, 'fy_format' => 'full'];

        $prefix = $cfg['prefix'] ?: 'KW';
        $sep = $cfg['separator'] ?? '-';
        $pad = max(2, (int) ($cfg['padding'] ?? 4));
        $seq = max(1, $overrideSeq ?? (int) ($cfg['next_seq'] ?? 1));
        $padded = str_pad((string) $seq, $pad, '0', STR_PAD_LEFT);

        if (! empty($cfg['use_fy'])) {
            $fy = $this->indianFinancialYear($cfg['fy_format'] ?? 'full');

            return "{$prefix}/{$fy}/{$padded}";
        }

        return "{$prefix}{$sep}{$padded}";
    }

    public function indianFinancialYear(string $fyFormat = 'full'): string
    {
        $now = now();
        $startYear = $now->month >= 4 ? $now->year : ($now->year - 1);
        $endShort = str_pad((string) (($startYear + 1) % 100), 2, '0', STR_PAD_LEFT);

        if ($fyFormat === 'short') {
            $startShort = str_pad((string) ($startYear % 100), 2, '0', STR_PAD_LEFT);

            return "{$startShort}-{$endShort}";
        }

        return "{$startYear}-{$endShort}";
    }

    private function handleImageField(
        Request $request,
        array $validated,
        string $field,
        ?string $currentPath,
        array &$uploadedPaths
    ): ?string {
        $path = $currentPath;
        if (! empty($validated["remove_{$field}"])) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            $path = null;
        }
        if ($request->hasFile($field) && $request->file($field) instanceof UploadedFile && $request->file($field)->isValid()) {
            $newPath = $request->file($field)->store('karigar-settings', 'public');
            $uploadedPaths[] = $newPath;
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            $path = $newPath;
        }

        return $path;
    }
}
