<?php

namespace App\Services;

use App\Models\CustomerOrder;
use App\Models\OrderSetting;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrderSettingService
{
    public const ALL_COLUMNS = [
        'item_name' => ['label' => 'Item name', 'desc' => 'Ornament / product name'],
        'carat_purity' => ['label' => 'Carat / Purity', 'desc' => '22K, 18K, 925'],
        'qty' => ['label' => 'Qty', 'desc' => 'Pieces of the item'],
        'size' => ['label' => 'Size', 'desc' => 'Ring size, chain length'],
        'gross_wt' => ['label' => 'Gross wt', 'desc' => 'Total weight'],
        'less_wt' => ['label' => 'Less wt', 'desc' => 'Stone / lacquer deduction'],
        'net_wt' => ['label' => 'Net wt', 'desc' => 'Gross - Less'],
        'wastage' => ['label' => 'Wastage', 'desc' => 'Wastage gm or %'],
        'fine_wt' => ['label' => 'Fine wt', 'desc' => 'Pure metal weight'],
        'making' => ['label' => 'Making', 'desc' => 'Making charges'],
        'labour' => ['label' => 'Labour', 'desc' => 'Labour charges'],
        'item_remark' => ['label' => 'Item remark', 'desc' => 'Note for the item'],
        'amount' => ['label' => 'Amount', 'desc' => 'Line total'],
    ];

    public const DEFAULT_COLUMNS = [
        'item_name',
        'carat_purity',
        'qty',
        'gross_wt',
        'fine_wt',
        'amount',
    ];

    public const DEFAULT_STATUS_FORMATS = [
        'pending' => 'default',
        'karigar_work' => 'default',
        'purchase_pending' => 'default',
        'ready_for_sale' => 'default',
        'delivery_completed' => 'default',
    ];

    public const DEMO_ASSETS = [
        'gold_ring' => 'images/order-demos/gold-ring.svg',
        'monogram' => 'images/order-demos/monogram.svg',
        'diamond' => 'images/order-demos/diamond.svg',
        'signature' => 'images/order-demos/signature-sample.svg',
        'round_seal' => 'images/order-demos/round-seal-sample.svg',
    ];

    public function getSettings(): OrderSetting
    {
        $setting = OrderSetting::first();
        if ($setting) {
            return $setting;
        }

        $company = config('company');

        return OrderSetting::create([
            'default_format' => 'a4',
            'status_formats' => self::DEFAULT_STATUS_FORMATS,
            'receipt_title' => 'ORDER RECEIPT',
            'show_shop_header' => true,
            'show_order_remark' => true,
            'show_advance_balance' => true,
            'show_signature_lines' => true,
            'show_urgent_tag' => true,
            'enabled_columns' => self::DEFAULT_COLUMNS,
            'show_logo' => true,
            'watermark_opacity' => 6,
            'shop_name' => $company['name'] ?? 'JUST UDHARI JEWELLERS',
            'shop_address' => $company['address'] ?? '',
            'shop_phone' => $company['phone'] ?? '',
            'shop_gstin' => $company['gstin'] ?? '',
            'header_color' => '#FF7900',
            'footer_text' => $company['footer_note'] ?? 'This is a computer generated receipt · Thank you for your order',
            'order_prefix' => 'ORD',
            'numbering_mode' => 'simple',
            'number_padding' => 5,
            'next_order_number' => ((int) (CustomerOrder::withTrashed()->max('id') ?? 0)) + 1,
            'number_separator' => '-',
            'fy_format' => 'full',
            'terms_conditions' => $company['terms'] ?? [
                '1. Goods once sold will not be taken back or exchanged.',
                '2. All disputes are subject to jurisdiction only.',
                '3. Interest @ 18% p.a. will be charged if payment is delayed.',
                '4. Certified that the particulars given above are true and correct.',
                '5. This is a computer generated invoice / order receipt.',
            ],
            'declaration_text' => $company['declaration'] ?? "Subjected to Jurisdiction only\nE & O.E",
            'show_terms' => true,
            'show_declaration' => true,
            'show_customer_signature' => true,
            'show_authorised_signature' => true,
            'show_cash_due' => true,
            'show_gold_due' => true,
            'show_silver_due' => true,
            'due_balance_format' => 'both',
            'show_advance_breakdown' => true,
            'thank_you_message' => 'Thank you for your order',
        ]);
    }

    public function updateSettings(array $validated, Request $request): OrderSetting
    {
        $uploadedPaths = [];

        try {
            return DB::transaction(function () use ($validated, $request, &$uploadedPaths) {
                $setting = $this->getSettings();
                $locked = OrderSetting::where('id', $setting->id)->lockForUpdate()->firstOrFail();

                $mpin = (string) ($validated['security_mpin'] ?? '');
                if ($locked->security_mpin_hash) {
                    if (! Hash::check($mpin, $locked->security_mpin_hash)) {
                        throw ValidationException::withMessages([
                            'security_mpin' => 'Incorrect Security MPIN. Please try again.',
                        ]);
                    }
                    $mpinHash = $locked->security_mpin_hash;
                } else {
                    if (! preg_match('/^\d{4}$/', $mpin)) {
                        throw ValidationException::withMessages([
                            'security_mpin' => 'Please set a valid 4-digit Security MPIN.',
                        ]);
                    }
                    $mpinHash = Hash::make($mpin);
                }

                $mode = (string) ($validated['numbering_mode'] ?? $locked->numbering_mode ?? 'simple');
                $prefix = strtoupper(trim((string) ($validated['order_prefix'] ?? $locked->order_prefix ?? 'ORD')));
                $sep = array_key_exists('number_separator', $validated)
                    ? (string) ($validated['number_separator'] ?? '')
                    : (string) ($locked->number_separator ?? '-');
                $pad = (int) ($validated['number_padding'] ?? $locked->number_padding ?? 5);
                $nextNum = (int) ($validated['next_order_number'] ?? $locked->next_order_number ?? 1);
                $fyFmt = (string) ($validated['fy_format'] ?? $locked->fy_format ?? 'full');

                $candidateOrderNo = $this->formatOrderNumber($prefix, $sep, $pad, $nextNum, $mode, $fyFmt);
                if (CustomerOrder::withTrashed()->where('order_no', $candidateOrderNo)->exists()) {
                    throw ValidationException::withMessages([
                        'next_order_number' => "Order number {$candidateOrderNo} already exists. Choose a higher sequence number.",
                    ]);
                }

                // 1. Logo
                $logoPath = $locked->logo_path;
                $logoDemo = array_key_exists('logo_demo', $validated) ? $validated['logo_demo'] : $locked->logo_demo;
                if (! empty($validated['remove_logo'])) {
                    if ($logoPath) {
                        Storage::disk('public')->delete($logoPath);
                    }
                    $logoPath = null;
                    $logoDemo = null;
                }
                if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
                    $newPath = $this->sanitizeAndStoreImage($request->file('logo'), 'order-settings');
                    $uploadedPaths[] = $newPath;
                    if ($logoPath) {
                        Storage::disk('public')->delete($logoPath);
                    }
                    $logoPath = $newPath;
                    $logoDemo = null;
                } elseif (! empty($validated['logo_demo'])) {
                    if ($logoPath) {
                        Storage::disk('public')->delete($logoPath);
                        $logoPath = null;
                    }
                }

                // 2. Signature
                $sigPath = $locked->signature_path;
                $sigDemo = array_key_exists('signature_demo', $validated) ? $validated['signature_demo'] : $locked->signature_demo;
                if (! empty($validated['remove_signature'])) {
                    if ($sigPath) {
                        Storage::disk('public')->delete($sigPath);
                    }
                    $sigPath = null;
                    $sigDemo = null;
                }
                if ($request->hasFile('signature') && $request->file('signature')->isValid()) {
                    $newPath = $this->sanitizeAndStoreImage($request->file('signature'), 'order-settings');
                    $uploadedPaths[] = $newPath;
                    if ($sigPath) {
                        Storage::disk('public')->delete($sigPath);
                    }
                    $sigPath = $newPath;
                    $sigDemo = null;
                } elseif (! empty($validated['signature_demo'])) {
                    if ($sigPath) {
                        Storage::disk('public')->delete($sigPath);
                        $sigPath = null;
                    }
                }

                // 3. Watermark
                $wmPath = $locked->watermark_path;
                $wmDemo = array_key_exists('watermark_demo', $validated) ? $validated['watermark_demo'] : $locked->watermark_demo;
                if (! empty($validated['remove_watermark'])) {
                    if ($wmPath) {
                        Storage::disk('public')->delete($wmPath);
                    }
                    $wmPath = null;
                    $wmDemo = null;
                }
                if ($request->hasFile('watermark') && $request->file('watermark')->isValid()) {
                    $newPath = $this->sanitizeAndStoreImage($request->file('watermark'), 'order-settings');
                    $uploadedPaths[] = $newPath;
                    if ($wmPath) {
                        Storage::disk('public')->delete($wmPath);
                    }
                    $wmPath = $newPath;
                    $wmDemo = null;
                } elseif (! empty($validated['watermark_demo'])) {
                    if ($wmPath) {
                        Storage::disk('public')->delete($wmPath);
                        $wmPath = null;
                    }
                }

                $terms = $validated['terms_conditions'] ?? $locked->terms_conditions ?? [];
                if (is_string($terms)) {
                    $terms = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $terms) ?: [])));
                }

                $locked->update([
                    'default_format' => $validated['default_format'],
                    'status_formats' => $validated['status_formats'] ?? ($locked->status_formats ?? self::DEFAULT_STATUS_FORMATS),
                    'receipt_title' => trim((string) ($validated['receipt_title'] ?? $locked->receipt_title ?? 'ORDER RECEIPT')),
                    'show_shop_header' => array_key_exists('show_shop_header', $validated) ? (bool) $validated['show_shop_header'] : $locked->show_shop_header,
                    'show_order_remark' => array_key_exists('show_order_remark', $validated) ? (bool) $validated['show_order_remark'] : $locked->show_order_remark,
                    'show_advance_balance' => array_key_exists('show_advance_balance', $validated) ? (bool) $validated['show_advance_balance'] : $locked->show_advance_balance,
                    'show_signature_lines' => array_key_exists('show_signature_lines', $validated) ? (bool) $validated['show_signature_lines'] : $locked->show_signature_lines,
                    'show_urgent_tag' => array_key_exists('show_urgent_tag', $validated) ? (bool) $validated['show_urgent_tag'] : $locked->show_urgent_tag,
                    'enabled_columns' => array_values($validated['enabled_columns']),
                    'logo_path' => $logoPath,
                    'logo_demo' => $logoDemo,
                    'signature_path' => $sigPath,
                    'signature_demo' => $sigDemo,
                    'watermark_path' => $wmPath,
                    'watermark_demo' => $wmDemo,
                    'watermark_opacity' => (int) ($validated['watermark_opacity'] ?? $locked->watermark_opacity ?? 6),
                    'show_logo' => array_key_exists('show_logo', $validated) ? (bool) $validated['show_logo'] : $locked->show_logo,
                    'shop_name' => $validated['shop_name'] ?? $locked->shop_name,
                    'shop_tagline' => $validated['shop_tagline'] ?? $locked->shop_tagline,
                    'shop_address' => $validated['shop_address'] ?? $locked->shop_address,
                    'shop_phone' => $validated['shop_phone'] ?? $locked->shop_phone,
                    'shop_email' => $validated['shop_email'] ?? $locked->shop_email,
                    'shop_gstin' => $validated['shop_gstin'] ?? $locked->shop_gstin,
                    'header_color' => $validated['header_color'] ?? $locked->header_color ?? '#FF7900',
                    'footer_text' => $validated['footer_text'] ?? $locked->footer_text,
                    'order_prefix' => $prefix ?: 'ORD',
                    'numbering_mode' => $mode,
                    'number_padding' => $pad,
                    'next_order_number' => $nextNum,
                    'number_separator' => $sep,
                    'fy_format' => $fyFmt,
                    'terms_conditions' => $terms,
                    'declaration_text' => $validated['declaration_text'] ?? $locked->declaration_text,
                    'due_balance_format' => $validated['due_balance_format'] ?? $locked->due_balance_format ?? 'both',
                    'show_terms' => array_key_exists('show_terms', $validated) ? (bool) $validated['show_terms'] : $locked->show_terms,
                    'show_declaration' => array_key_exists('show_declaration', $validated) ? (bool) $validated['show_declaration'] : $locked->show_declaration,
                    'show_customer_signature' => array_key_exists('show_customer_signature', $validated) ? (bool) $validated['show_customer_signature'] : $locked->show_customer_signature,
                    'show_authorised_signature' => array_key_exists('show_authorised_signature', $validated) ? (bool) $validated['show_authorised_signature'] : $locked->show_authorised_signature,
                    'show_cash_due' => array_key_exists('show_cash_due', $validated) ? (bool) $validated['show_cash_due'] : $locked->show_cash_due,
                    'show_gold_due' => array_key_exists('show_gold_due', $validated) ? (bool) $validated['show_gold_due'] : $locked->show_gold_due,
                    'show_silver_due' => array_key_exists('show_silver_due', $validated) ? (bool) $validated['show_silver_due'] : $locked->show_silver_due,
                    'show_advance_breakdown' => array_key_exists('show_advance_breakdown', $validated) ? (bool) $validated['show_advance_breakdown'] : $locked->show_advance_breakdown,
                    'thank_you_message' => $validated['thank_you_message'] ?? $locked->thank_you_message,
                    'security_mpin_hash' => $mpinHash,
                ]);

                return $locked->fresh();
            });
        } catch (\Throwable $e) {
            if (! empty($uploadedPaths)) {
                Storage::disk('public')->delete($uploadedPaths);
            }
            throw $e;
        }
    }

    public function resolveFormatForOrder(CustomerOrder $order, ?OrderSetting $setting = null): string
    {
        $setting ??= $this->getSettings();
        $map = $setting->status_formats ?? self::DEFAULT_STATUS_FORMATS;
        $key = match ($order->status) {
            'karigar_work' => 'karigar_work',
            'purchase_pending' => 'purchase_pending',
            'ready_for_sale' => 'ready_for_sale',
            'delivery_completed' => 'delivery_completed',
            default => 'pending',
        };

        $chosen = $map[$key] ?? 'default';
        if (in_array($chosen, ['a4', 'thermal'], true)) {
            return $chosen;
        }

        return in_array($setting->default_format, ['a4', 'thermal'], true) ? $setting->default_format : 'a4';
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

    public function formatOrderNumber(
        string $prefix,
        string $separator,
        int $padding,
        int $number,
        string $mode = 'simple',
        string $fyFormat = 'full'
    ): string {
        $padded = str_pad((string) max(1, $number), max(1, $padding), '0', STR_PAD_LEFT);

        return match ($mode) {
            'numeric' => $padded,
            'financial_year' => ($prefix ?: 'ORD').'/'.$this->indianFinancialYear($fyFormat).'/'.$padded,
            default => ($prefix ?: 'ORD').$separator.$padded,
        };
    }

    public function nextOrderNumberPreview(?OrderSetting $setting = null): string
    {
        $setting ??= $this->getSettings();
        $num = max(1, (int) $setting->next_order_number);
        $prefix = (string) ($setting->order_prefix ?: 'ORD');
        $sep = (string) ($setting->number_separator ?? '-');
        $pad = max(1, (int) ($setting->number_padding ?: 5));
        $mode = (string) ($setting->numbering_mode ?: 'simple');
        $fyFmt = (string) ($setting->fy_format ?: 'full');

        while (CustomerOrder::withTrashed()->where('order_no', $this->formatOrderNumber($prefix, $sep, $pad, $num, $mode, $fyFmt))->exists()) {
            $num++;
        }

        return $this->formatOrderNumber($prefix, $sep, $pad, $num, $mode, $fyFmt);
    }

    public function generateSafeNextOrderNumber(): string
    {
        $setting = $this->getSettings();
        $locked = OrderSetting::where('id', $setting->id)->lockForUpdate()->firstOrFail();

        $num = max(1, (int) $locked->next_order_number);
        $prefix = (string) ($locked->order_prefix ?: 'ORD');
        $sep = (string) ($locked->number_separator ?? '-');
        $pad = max(1, (int) ($locked->number_padding ?: 5));
        $mode = (string) ($locked->numbering_mode ?: 'simple');
        $fyFmt = (string) ($locked->fy_format ?: 'full');

        while (CustomerOrder::withTrashed()->where('order_no', $this->formatOrderNumber($prefix, $sep, $pad, $num, $mode, $fyFmt))->exists()) {
            $num++;
        }

        $orderNo = $this->formatOrderNumber($prefix, $sep, $pad, $num, $mode, $fyFmt);
        $locked->update(['next_order_number' => $num + 1]);

        return $orderNo;
    }

    public function resolveImageDataUri(?string $storagePath, ?string $demoKey): ?string
    {
        if ($storagePath) {
            $fullPath = storage_path('app/public/'.$storagePath);
            if (is_file($fullPath)) {
                $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                $mime = $ext === 'svg' ? 'image/svg+xml' : (mime_content_type($fullPath) ?: 'image/png');

                return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($fullPath));
            }
        }

        if ($demoKey && isset(self::DEMO_ASSETS[$demoKey])) {
            $demoFile = public_path(self::DEMO_ASSETS[$demoKey]);
            if (is_file($demoFile)) {
                return 'data:image/svg+xml;base64,'.base64_encode((string) file_get_contents($demoFile));
            }
        }

        return null;
    }

    public function buildTransientPreviewSetting(array $input): OrderSetting
    {
        $saved = $this->getSettings();
        $preview = $saved->replicate();

        foreach ([
            'default_format', 'receipt_title', 'shop_name', 'shop_tagline', 'shop_address', 'shop_phone',
            'shop_email', 'shop_gstin', 'header_color', 'footer_text', 'declaration_text',
            'thank_you_message', 'order_prefix', 'number_separator', 'numbering_mode', 'fy_format',
            'due_balance_format', 'logo_demo', 'signature_demo', 'watermark_demo',
        ] as $field) {
            if (array_key_exists($field, $input)) {
                $preview->{$field} = $input[$field];
            }
        }

        if (isset($input['watermark_opacity'])) {
            $preview->watermark_opacity = max(1, min(100, (int) $input['watermark_opacity']));
        }
        if (isset($input['number_padding'])) {
            $preview->number_padding = max(3, min(6, (int) $input['number_padding']));
        }
        if (isset($input['next_order_number'])) {
            $preview->next_order_number = max(1, (int) $input['next_order_number']);
        }

        foreach ([
            'show_shop_header', 'show_order_remark', 'show_advance_balance', 'show_signature_lines',
            'show_urgent_tag', 'show_logo', 'show_terms', 'show_declaration',
            'show_customer_signature', 'show_authorised_signature', 'show_cash_due',
            'show_gold_due', 'show_silver_due', 'show_advance_breakdown',
        ] as $boolField) {
            if (array_key_exists($boolField, $input)) {
                $preview->{$boolField} = filter_var($input[$boolField], FILTER_VALIDATE_BOOLEAN);
            }
        }

        if (! empty($input['enabled_columns']) && is_array($input['enabled_columns'])) {
            $valid = array_values(array_intersect($input['enabled_columns'], array_keys(self::ALL_COLUMNS)));
            if (! empty($valid)) {
                $preview->enabled_columns = $valid;
            }
        }

        if (isset($input['terms_conditions'])) {
            $terms = $input['terms_conditions'];
            if (is_string($terms)) {
                $terms = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $terms) ?: [])));
            }
            $preview->terms_conditions = is_array($terms) ? $terms : [];
        }

        if (! empty($input['remove_logo'])) {
            $preview->logo_path = null;
            $preview->logo_demo = null;
        }
        if (! empty($input['remove_signature'])) {
            $preview->signature_path = null;
            $preview->signature_demo = null;
        }
        if (! empty($input['remove_watermark'])) {
            $preview->watermark_path = null;
            $preview->watermark_demo = null;
        }

        return $preview;
    }

    private function sanitizeAndStoreImage(UploadedFile $file, string $dir): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'svg') {
            $raw = (string) file_get_contents($file->getRealPath());
            $clean = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $raw) ?? $raw;
            $clean = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
            $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;
            $filename = $dir.'/'.uniqid('svg_', true).'.svg';
            Storage::disk('public')->put($filename, $clean);

            return $filename;
        }

        return $file->store($dir, 'public');
    }
}
