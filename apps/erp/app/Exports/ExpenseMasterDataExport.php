<?php

namespace App\Exports;

use App\Models\ExpenseCategory;
use App\Models\ExpenseBrand;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseMasterDataExport
{
    public function download(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Master Beban');
        
        // Headers
        $sheet->setCellValue('A1', 'KODE JENIS');
        $sheet->setCellValue('B1', 'NAMA JENIS');
        $sheet->setCellValue('C1', 'KODE MEREK');
        $sheet->setCellValue('D1', 'NAMA MEREK');

        // Fetch brands with categories
        $brands = ExpenseBrand::with('category')->orderBy('category_code')->orderBy('code')->get();
        $row = 2;
        $exportedCategoryCodes = [];

        foreach ($brands as $brand) {
            $sheet->setCellValue('A' . $row, $brand->category_code);
            $sheet->setCellValue('B' . $row, $brand->category ? $brand->category->name : '-');
            $sheet->setCellValue('C' . $row, $brand->code);
            $sheet->setCellValue('D' . $row, $brand->name);
            
            $exportedCategoryCodes[] = $brand->category_code;
            $row++;
        }

        // Export categories that have no brands
        $categoriesWithoutBrands = ExpenseCategory::whereNotIn('code', array_unique($exportedCategoryCodes))
            ->orderBy('code')
            ->get();

        foreach ($categoriesWithoutBrands as $cat) {
            $sheet->setCellValue('A' . $row, $cat->code);
            $sheet->setCellValue('B' . $row, $cat->name);
            $sheet->setCellValue('C' . $row, '');
            $sheet->setCellValue('D' . $row, '');
            $row++;
        }

        // Styling headers
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="export_master_beban_' . date('Y-m-d') . '.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
