<?php

namespace App\Exports;

use App\Models\ExpenseBrand;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandLimitTemplateExport
{
    public function download(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        
        // --- Sheet 1: Template Pengisian ---
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Limit Merek');
        
        // Headers
        $sheet->setCellValue('A1', 'KODE MEREK');
        $sheet->setCellValue('B1', 'NAMA MEREK');
        $sheet->setCellValue('C1', 'LIMIT ANGGARAN');
        $sheet->setCellValue('D1', 'PERIODE (YYYY-MM)');

        // Mengambil semua merek dari database
        $brands = ExpenseBrand::orderBy('code')->get();
        $row = 2;
        $defaultPeriod = now()->format('Y-m');

        foreach ($brands as $b) {
            $sheet->setCellValue('A' . $row, $b->code);
            $sheet->setCellValue('B' . $row, $b->name);
            $sheet->setCellValue('C' . $row, 0); // Default limit 0
            $sheet->setCellValue('D' . $row, $defaultPeriod);
            $row++;
        }

        // Styling headers
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set active sheet back to Sheet 1
        $spreadsheet->setActiveSheetIndex(0);

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="template_limit_anggaran_merek.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
