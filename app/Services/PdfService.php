<?php

namespace App\Services;

use App\Helpers\CommonHelper;
use App\Models\CustomerOrder;
use App\Models\OrderSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class PdfService
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly OrderSettingService $settingService
    ) {}

    public function renderOrderReceipt(CustomerOrder $order, bool $download = false): Response
    {
        $order->load(['customer', 'items', 'advances']);
        $setting = $this->settingService->getSettings();
        $format = $this->settingService->resolveFormatForOrder($order, $setting);

        return $this->buildReceiptPdf($order, $setting, $format, $download, false);
    }

    public function renderSamplePreviewReceipt(OrderSetting $setting): Response
    {
        $sampleOrder = new CustomerOrder([
            'order_no' => $this->settingService->nextOrderNumberPreview($setting),
            'order_date' => now(),
            'due_date' => now()->addDays(4),
            'is_urgent' => true,
            'notes' => 'SAMPLE PREVIEW · Wedding set - 3 items, urgent delivery',
            'other_charges' => 500,
            'total_amount' => 613066,
            'paid_amount' => 95776,
            'balance_due' => 517290,
            'status' => 'new',
        ]);
        $sampleOrder->setRelation('customer', (object) [
            'name' => 'Arjun Singh (Sample)',
            'phone' => '9907012388',
        ]);
        $sampleOrder->setRelation('items', new Collection([
            (object) [
                'item_name' => 'Rope chain',
                'metal' => 'Gold',
                'carat' => '22K',
                'purity_pct' => 91.67,
                'qty' => 1,
                'size' => '22"',
                'gross_wt' => 14.500,
                'less_wt' => 0.000,
                'net_wt' => 14.500,
                'wastage_wt' => 0.290,
                'fine_wt' => 13.624,
                'making_charges' => 6500,
                'labour_amount' => 500,
                'item_remark' => 'Hallmark 916',
                'estimated_amount' => 208892,
            ],
            (object) [
                'item_name' => 'Kada',
                'metal' => 'Gold',
                'carat' => '22K',
                'purity_pct' => 91.67,
                'qty' => 2,
                'size' => '2.4',
                'gross_wt' => 22.000,
                'less_wt' => 0.500,
                'net_wt' => 21.500,
                'wastage_wt' => 0.430,
                'fine_wt' => 19.984,
                'making_charges' => 8000,
                'labour_amount' => 1000,
                'item_remark' => 'Matte finish',
                'estimated_amount' => 307644,
            ],
        ]));
        $sampleOrder->setRelation('advances', new Collection([
            (object) ['payment_type' => 'cash', 'amount' => 20000, 'metal_wt' => 0, 'payment_mode' => 'Cash', 'reference_no' => null],
            (object) ['payment_type' => 'online', 'amount' => 25000, 'metal_wt' => 0, 'payment_mode' => 'SBI', 'reference_no' => 'UPI102'],
            (object) ['payment_type' => 'gold', 'amount' => 38806, 'metal_wt' => 2.500, 'payment_mode' => 'Gold', 'reference_no' => null],
            (object) ['payment_type' => 'silver', 'amount' => 11970, 'metal_wt' => 100.000, 'payment_mode' => 'Silver', 'reference_no' => null],
        ]));

        $format = $setting->default_format === 'thermal' ? 'thermal' : 'a4';

        return $this->buildReceiptPdf($sampleOrder, $setting, $format, false, true);
    }

    private function buildReceiptPdf(CustomerOrder $order, OrderSetting $setting, string $format, bool $download, bool $isSamplePreview = false): Response
    {
        $items = $order->items;
        $advances = $order->advances;

        $totalQty = (int) $items->sum('qty');
        $totalGross = round((float) $items->sum('gross_wt'), 3);
        $totalFine = round((float) $items->sum('fine_wt'), 3);
        $itemAmount = round((float) $items->sum('estimated_amount'), 2);
        $otherCharges = round((float) ($order->other_charges ?? 0), 2);
        $totalAmount = round((float) $order->total_amount, 2);
        $paidAmount = round((float) $order->paid_amount, 2);
        $balanceDue = round((float) $order->balance_due, 2);

        $goldGross = round((float) $items->where('metal', 'Gold')->sum('gross_wt'), 3);
        $goldFine = round((float) $items->where('metal', 'Gold')->sum('fine_wt'), 3);
        $silverGross = round((float) $items->where('metal', 'Silver')->sum('gross_wt'), 3);
        $silverFine = round((float) $items->where('metal', 'Silver')->sum('fine_wt'), 3);

        $cashAdvance = round((float) $advances->where('payment_type', 'cash')->sum('amount'), 2);
        $onlineAdvances = $advances->where('payment_type', 'online')->values();
        $goldAdvanceAmt = round((float) $advances->where('payment_type', 'gold')->sum('amount'), 2);
        $goldAdvanceWt = round((float) $advances->where('payment_type', 'gold')->sum('metal_wt'), 3);
        $silverAdvanceAmt = round((float) $advances->where('payment_type', 'silver')->sum('amount'), 2);
        $silverAdvanceWt = round((float) $advances->where('payment_type', 'silver')->sum('metal_wt'), 3);

        $enabledColumns = $setting->enabled_columns ?: OrderSettingService::DEFAULT_COLUMNS;
        if ($format === 'thermal') {
            $enabledColumns = array_slice($enabledColumns, 0, 6);
        }

        $logoDataUri = $setting->show_logo
            ? $this->settingService->resolveImageDataUri($setting->logo_path, $setting->logo_demo)
            : null;
        $signatureDataUri = $isSamplePreview
            ? $this->settingService->resolveImageDataUri($setting->signature_path, $setting->signature_demo)
            : $this->settingService->resolveImageDataUri($setting->signature_path, null);
        $watermarkDataUri = $this->settingService->resolveImageDataUri($setting->watermark_path, $setting->watermark_demo);

        $viewName = $format === 'thermal' ? 'orders.pdf.order-receipt-thermal' : 'orders.pdf.order-receipt';
        $pdf = Pdf::loadView($viewName, [
            'order' => $order,
            'setting' => $setting,
            'enabledColumns' => $enabledColumns,
            'logoDataUri' => $logoDataUri,
            'signatureDataUri' => $signatureDataUri,
            'watermarkDataUri' => $watermarkDataUri,
            'watermarkOpacity' => max(1, min(100, (int) ($setting->watermark_opacity ?? 6))),
            'isSamplePreview' => $isSamplePreview,
            'company' => config('company'),
            'totalQty' => $totalQty,
            'totalGross' => $totalGross,
            'totalFine' => $totalFine,
            'goldGross' => $goldGross,
            'goldFine' => $goldFine,
            'silverGross' => $silverGross,
            'silverFine' => $silverFine,
            'itemAmount' => $itemAmount,
            'otherCharges' => $otherCharges,
            'totalAmount' => $totalAmount,
            'paidAmount' => $paidAmount,
            'balanceDue' => $balanceDue,
            'amountInWords' => CommonHelper::amountInWords($totalAmount),
            'cashAdvance' => $cashAdvance,
            'onlineAdvances' => $onlineAdvances,
            'goldAdvanceAmt' => $goldAdvanceAmt,
            'goldAdvanceWt' => $goldAdvanceWt,
            'silverAdvanceAmt' => $silverAdvanceAmt,
            'silverAdvanceWt' => $silverAdvanceWt,
        ]);

        if ($format === 'thermal') {
            $heightPt = max(420, 340 + ($items->count() * 28));
            $pdf->setPaper([0, 0, 226.77, $heightPt], 'portrait');
        } else {
            $pdf->setPaper('a4', 'portrait');
        }

        $filename = "Order-Receipt-{$order->order_no}.pdf";

        return $download ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function renderCategoryReport(string $category, Request $request, bool $download = false): Response
    {
        $orders = $this->reportService->getCategoryOrders($category, $request);
        $title = $this->reportService->categoryTitle($category);

        $pdf = Pdf::loadView('orders.pdf.category-report', [
            'orders' => $orders,
            'reportTitle' => $title,
            'company' => config('company'),
            'generatedAt' => now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'landscape');

        $filename = 'Orders-'.str_replace(' ', '-', $title).'-'.date('Ymd-His').'.pdf';

        return $download ? $pdf->download($filename) : $pdf->stream($filename);
    }
}
