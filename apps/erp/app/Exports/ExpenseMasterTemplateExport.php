<?php

namespace App\Exports;

use App\Models\ExpenseCategory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseMasterTemplateExport
{
    public function download(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        
        // --- Sheet 1: Template Pengisian ---
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Master Beban');
        
        // Headers
        $sheet->setCellValue('A1', 'KODE JENIS');
        $sheet->setCellValue('B1', 'NAMA JENIS');
        $sheet->setCellValue('C1', 'KODE MEREK');
        $sheet->setCellValue('D1', 'NAMA MEREK');

        // Contoh Pengisian
        $sheet->setCellValue('A2', 'B-1000');
        $sheet->setCellValue('B2', 'Biaya Internet');
        $sheet->setCellValue('C2', 'B-1001');
        $sheet->setCellValue('D2', 'Internet Office');

        $sheet->setCellValue('A3', 'B-1000');
        $sheet->setCellValue('B3', 'Biaya Internet');
        $sheet->setCellValue('C3', 'B-1002');
        $sheet->setCellValue('D3', 'Internet Cab02');

        // Styling headers
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // --- Sheet 2: Referensi Jenis Beban ---
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi Jenis');

        $refSheet->setCellValue('A1', 'DAFTAR JENIS BEBAN AKTIF');
        $refSheet->setCellValue('A2', 'KODE JENIS');
        $refSheet->setCellValue('B2', 'NAMA JENIS');
        $refSheet->getStyle('A1:B2')->getFont()->setBold(true);

        $categories = ExpenseCategory::orderBy('code')->get();
        $row = 3;
        foreach ($categories as $cat) {
            $refSheet->setCellValue('A' . $row, $cat->code);
            $refSheet->setCellValue('B' . $row, $cat->name);
            $row++;
        }

        foreach (range('A', 'B') as $col) {
            $refSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set active sheet back to Sheet 1
        $spreadsheet->setActiveSheetIndex(0);

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="template_master_beban.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
