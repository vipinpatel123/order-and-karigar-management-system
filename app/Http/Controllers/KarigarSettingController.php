<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateKarigarSettingRequest;
use App\Models\BankAccount;
use App\Models\OrderSetting;
use App\Services\KarigarSettingService;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KarigarSettingController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly KarigarSettingService $settingService
    ) {}

    public function index(): View
    {
        $setting = $this->settingService->getSettings();
        $bankAccounts = class_exists(BankAccount::class) ? BankAccount::orderBy('bank_name')->get() : collect();
        $hasMpin = ! empty(OrderSetting::first()?->security_mpin_hash);

        $previews = [];
        foreach (array_keys(KarigarSettingService::DEFAULT_NUMBERING) as $key) {
            $previews[$key] = $this->settingService->formatDocumentNumber($key, $setting);
        }

        return view('karigar.settings', [
            'pageTitle' => 'Karigar Work Settings',
            'setting' => $setting,
            'hasMpin' => $hasMpin,
            'bankAccounts' => $bankAccounts,
            'documentTypes' => KarigarSettingService::DOCUMENT_TYPES,
            'printFields' => KarigarSettingService::PRINT_FIELDS,
            'numberingPreviews' => $previews,
        ]);
    }

    public function update(UpdateKarigarSettingRequest $request): JsonResponse
    {
        $rateKey = 'karigar-settings-mpin:'.$request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return $this->errorResponse("Too many incorrect MPIN attempts. Try again in {$seconds}s.", [
                'security_mpin' => ["Too many incorrect MPIN attempts. Try again in {$seconds} seconds."],
            ], 429);
        }

        try {
            $setting = $this->settingService->updateSettings($request->validated(), $request);
            RateLimiter::clear($rateKey);

            $previews = [];
            foreach (array_keys(KarigarSettingService::DEFAULT_NUMBERING) as $key) {
                $previews[$key] = $this->settingService->formatDocumentNumber($key, $setting);
            }

            return $this->successResponse('Karigar Work settings saved successfully.', [
                'setting' => $setting,
                'previews' => $previews,
                'logo_url' => $setting->logo_path ? asset('storage/'.$setting->logo_path) : null,
                'signature_url' => $setting->signature_path ? asset('storage/'.$setting->signature_path) : null,
                'seal_url' => $setting->seal_path ? asset('storage/'.$setting->seal_path) : null,
                'watermark_url' => $setting->watermark_path ? asset('storage/'.$setting->watermark_path) : null,
            ]);
        } catch (ValidationException $e) {
            if (array_key_exists('security_mpin', $e->errors())) {
                RateLimiter::hit($rateKey, 60);
            }

            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        } catch (\Throwable $e) {
            report($e);

            return $this->errorResponse('Unable to save Karigar settings: '.$e->getMessage(), [], 500);
        }
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate(['security_mpin' => ['required', 'digits:4']]);

        try {
            $setting = $this->settingService->resetToDefault((string) $request->input('security_mpin'));

            return $this->successResponse('Karigar Work settings reset to defaults.', ['setting' => $setting]);
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), $e->errors(), 422);
        }
    }

    public function previewPdf(Request $request): Response
    {
        $setting = $this->settingService->getSettings();
        $docType = (string) $request->query('doc_type', 'work_issue_slip');
        $format = (string) $request->query('format', $setting->print_formats[$docType] ?? 'a4_portrait');
        $download = $request->boolean('download');

        $view = $format === 'thermal_80mm' ? 'karigar.pdf.setting-preview-thermal' : 'karigar.pdf.setting-preview-a4';
        $pdf = Pdf::loadView($view, [
            'setting' => $setting,
            'docType' => $docType,
            'docTitle' => KarigarSettingService::DOCUMENT_TYPES[$docType] ?? 'Karigar Work Slip',
            'fields' => $setting->print_fields ?? array_fill_keys(array_keys(KarigarSettingService::PRINT_FIELDS), true),
        ]);

        if ($format === 'thermal_80mm') {
            $pdf->setPaper([0, 0, 226.77, 600], 'portrait');
        } elseif ($format === 'a4_landscape') {
            $pdf->setPaper('a4', 'landscape');
        } else {
            $pdf->setPaper('a4', 'portrait');
        }

        return $download
            ? $pdf->download("karigar-{$docType}-preview.pdf")
            : $pdf->stream("karigar-{$docType}-preview.pdf");
    }
}
