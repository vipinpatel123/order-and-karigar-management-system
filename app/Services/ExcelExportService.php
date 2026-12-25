<?php

namespace App\Services;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function exportCategoryXlsx(string $category, Request $request): StreamedResponse
    {
        $orders = $this->reportService->getCategoryOrders($category, $request);
        $title = $this->reportService->categoryTitle($category);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($title, 0, 31));

        $headers = [
            'Order ID',
            'Customer Name',
            'Mobile Number',
            'Product Name',
            'Metal',
            'Carat/Purity',
            'Quantity',
            'Gross Weight',
            'Fine Weight',
            'Karigar',
            'Order Date',
            'Delivery Date',
            'Total Amount',
            'Advance',
            'Balance Due',
            'Status',
            'Urgent',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '9A3412']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF3E6']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FF7900']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $rowNum = 2;
        $sumQty = 0;
        $sumGross = 0.0;
        $sumFine = 0.0;
        $sumTotal = 0.0;
        $sumAdv = 0.0;
        $sumBal = 0.0;
        $seenOrders = [];

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $isFirstOrderItem = ! isset($seenOrders[$order->id]);
                $seenOrders[$order->id] = true;

                $orderTotal = $isFirstOrderItem ? (float) $order->total_amount : 0.0;
                $orderAdv = $isFirstOrderItem ? (float) $order->paid_amount : 0.0;
                $orderBal = $isFirstOrderItem ? (float) $order->balance_due : 0.0;

                $qty = (int) $item->qty;
                $gross = (float) $item->gross_wt;
                $fine = (float) $item->fine_wt;

                $sheet->fromArray([
                    $order->order_no,
                    $order->customer?->name ?? '—',
                    $order->customer?->phone ?? '—',
                    $item->item_name,
                    $item->metal,
                    $item->carat && $item->carat !== '—' ? "{$item->carat} ({$item->purity_pct}%)" : "{$item->purity_pct}%",
                    $qty,
                    $gross,
                    $fine,
                    $item->karigar?->name ?? '—',
                    $order->order_date?->format('d M Y') ?? '—',
                    $order->due_date?->format('d M Y') ?? '—',
                    $orderTotal,
                    $orderAdv,
                    $orderBal,
                    ucwords(str_replace('_', ' ', $item->status)),
                    $order->is_urgent ? 'Yes' : 'No',
                ], null, "A{$rowNum}");

                $sheet->getStyle("H{$rowNum}:I{$rowNum}")->getNumberFormat()->setFormatCode('0.000');
                $sheet->getStyle("M{$rowNum}:O{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

                $sumQty += $qty;
                $sumGross += $gross;
                $sumFine += $fine;
                $sumTotal += $orderTotal;
                $sumAdv += $orderAdv;
                $sumBal += $orderBal;
                $rowNum++;
            }
        }

        // Totals Row
        $sheet->setCellValue("A{$rowNum}", 'TOTAL');
        $sheet->setCellValue("G{$rowNum}", $sumQty);
        $sheet->setCellValue("H{$rowNum}", $sumGross);
        $sheet->setCellValue("I{$rowNum}", $sumFine);
        $sheet->setCellValue("M{$rowNum}", $sumTotal);
        $sheet->setCellValue("N{$rowNum}", $sumAdv);
        $sheet->setCellValue("O{$rowNum}", $sumBal);
        $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle("H{$rowNum}:I{$rowNum}")->getNumberFormat()->setFormatCode('0.000');
        $sheet->getStyle("M{$rowNum}:O{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

        for ($col = 1; $col <= count($headers); $col++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
        }

        $filename = 'Orders-'.str_replace(' ', '-', $title).'-'.date('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
