<?php

namespace App\Exports;

use App\Models\Outlet;
use App\Models\Department;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseLimitTemplateExport
{
    public function download(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        
        // --- Sheet 1: Template Pengisian ---
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Limit');
        
        // Headers
        $sheet->setCellValue('A1', 'KODE CABANG');
        $sheet->setCellValue('B1', 'LIMIT SALDO');
        $sheet->setCellValue('C1', 'PERIODE');

        // Contoh Pengisian
        $sheet->setCellValue('A2', 'TKCAB02');
        $sheet->setCellValue('B2', 10000000);
        $sheet->setCellValue('C2', '07-2026');

        // Styling headers
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        foreach (range('A', 'C') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // --- Sheet 2: Referensi Data (Cabang) ---
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi Kode');

        $refSheet->setCellValue('A1', 'DAFTAR CABANG YANG VALID');
        $refSheet->setCellValue('A2', 'KODE CABANG');
        $refSheet->setCellValue('B2', 'NAMA CABANG');
        $refSheet->getStyle('A1:B2')->getFont()->setBold(true);

        $outlets = Outlet::orderBy('code')->get();
        $row = 3;
        foreach ($outlets as $o) {
            $refSheet->setCellValue('A' . $row, $o->code);
            $refSheet->setCellValue('B' . $row, $o->name);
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
        $response->headers->set('Content-Disposition', 'attachment;filename="template_limit_saldo_beban.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
