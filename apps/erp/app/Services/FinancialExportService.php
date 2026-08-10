<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;

class FinancialExportService
{
    public function __construct(protected FinancialReportService $reportService) {}

    /**
     * Build and stream-download a P&L Excel report.
     *
     * @param array $plData   Data from FinancialReportService::getPlData()
     * @param int|string $year  Report year label used in filename
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function exportProfitLossExcel(array $plData, int|string $year)
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Laba Rugi');

        // ── Title block ──────────────────────────────────────────────────────
        $sheet->setCellValue('A1', 'LAPORAN LABA RUGI');
        $sheet->mergeCells('A1:C1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->setCellValue('A2', 'PT MITRA SUBUR BERKAH');
        $sheet->mergeCells('A2:C2');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);

        $sheet->setCellValue('A3', 'Periode: ' . $plData['period_label']);
        $sheet->mergeCells('A3:C3');
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);

        // ── Header row ───────────────────────────────────────────────────────
        $sheet->setCellValue('A5', 'DESKRIPSI KATEGORI');
        $sheet->setCellValue('B5', 'NOMINAL');
        $sheet->getStyle('A5:B5')->getFont()->setBold(true);
        $sheet->getStyle('A5:B5')->getBorders()->getBottom()
              ->setBorderStyle(Border::BORDER_MEDIUM);

        // ── 1. Pendapatan (Laba Kotor) ────────────────────────────────────────
        $sheet->setCellValue('A6', '1. PENDAPATAN (LABA KOTOR)');
        $sheet->getStyle('A6')->getFont()->setBold(true);

        $sheet->setCellValue('A7', '   Laba IPOS');
        $sheet->setCellValue('B7', $plData['labaIpos']);

        $sheet->setCellValue('A8', '   Laba Otomax');
        $sheet->setCellValue('B8', $plData['labaOtomax']);

        $sheet->setCellValue('A9', '   Laba Tarik Tunai');
        $sheet->setCellValue('B9', $plData['labaTarikTunai']);

        $sheet->setCellValue('A10', 'TOTAL LABA KOTOR');
        $sheet->setCellValue('B10', $plData['total_laba_kotor']);
        $sheet->getStyle('A11:B11')->getFont()->setBold(true);
        $sheet->getStyle('A11:B11')->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A11:B11')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

        // ── 2. Beban Operasional ─────────────────────────────────────────────
        $sheet->setCellValue('A13', '2. BEBAN OPERASIONAL');
        $sheet->getStyle('A13')->getFont()->setBold(true);

        $row = 14;
        foreach ($plData['detailedExpenses'] as $exp) {
            $label = '   Beban '
                   . ($exp->category?->name ?? str_replace('_', ' ', $exp->category_id))
                   . ' (' . $exp->category_id . ')';
            $sheet->setCellValue('A' . $row, $label);
            $sheet->setCellValue('B' . $row, -$exp->total);
            $row++;
        }

        $sheet->setCellValue('A' . $row, 'TOTAL BEBAN OPERASIONAL');
        $sheet->setCellValue('B' . $row, -$plData['operatingExpenses']);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

        // ── 3. Laba Bersih ───────────────────────────────────────────────────
        $row += 2;
        $sheet->setCellValue('A' . $row, '3. LABA BERSIH OPERASIONAL (NET PROFIT)');
        $sheet->setCellValue('B' . $row, $plData['net_profit']);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getBottom()
              ->setBorderStyle(Border::BORDER_DOUBLE);

        // ── Number formatting & column widths ────────────────────────────────
        $sheet->getStyle('B7:B' . $row)->getNumberFormat()->setFormatCode('Rp #,##0.00');
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);

        // ── Stream download ──────────────────────────────────────────────────
        $writer   = new Xlsx($spreadsheet);
        $fileName = 'Laporan_Laba_Rugi_' . $year . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName);
    }
}
