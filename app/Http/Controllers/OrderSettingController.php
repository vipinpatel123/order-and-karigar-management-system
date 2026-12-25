<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateOrderSettingRequest;
use App\Services\OrderSettingService;
use App\Services\PdfService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderSettingController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly OrderSettingService $settingService,
        private readonly PdfService $pdfService
    ) {}

    public function index(): View
    {
        $setting = $this->settingService->getSettings();

        return view('orders.settings', [
            'pageTitle' => 'Order Setting',
            'setting' => $setting,
            'hasMpin' => ! empty($setting->security_mpin_hash),
            'allColumns' => OrderSettingService::ALL_COLUMNS,
            'nextOrderPreview' => $this->settingService->nextOrderNumberPreview($setting),
        ]);
    }

    public function update(UpdateOrderSettingRequest $request): JsonResponse
    {
        $rateKey = 'order-settings-mpin:'.$request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return $this->errorResponse("Too many incorrect MPIN attempts. Try again in {$seconds}s.", [
                'security_mpin' => ["Too many incorrect MPIN attempts. Try again in {$seconds} seconds."],
            ], 429);
        }

        try {
            $setting = $this->settingService->updateSettings($request->validated(), $request);
            RateLimiter::clear($rateKey);

            return $this->successResponse('Order settings saved successfully.', [
                'setting' => $setting,
                'has_mpin' => ! empty($setting->security_mpin_hash),
                'logo_url' => $setting->logo_path ? asset('storage/'.$setting->logo_path) : null,
                'signature_url' => $setting->signature_path ? asset('storage/'.$setting->signature_path) : null,
                'watermark_url' => $setting->watermark_path ? asset('storage/'.$setting->watermark_path) : null,
                'next_order_preview' => $this->settingService->nextOrderNumberPreview($setting),
            ]);
        } catch (ValidationException $e) {
            if (array_key_exists('security_mpin', $e->errors())) {
                RateLimiter::hit($rateKey, 60);
            }

            return $this->errorResponse('Validation failed', $e->errors(), 422);
        } catch (\Throwable $e) {
            report($e);

            return $this->errorResponse('Unable to save order settings.', null, 500);
        }
    }

    public function preview(Request $request): Response
    {
        $previewSetting = $this->settingService->buildTransientPreviewSetting($request->all());

        return $this->pdfService->renderSamplePreviewReceipt($previewSetting);
    }
}
