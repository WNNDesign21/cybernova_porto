<?php

namespace App\Exports;

use App\Models\BrandExpenseLimit;
use App\Models\Expense;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandExpenseLimitDetailsExport
{
    protected $filterBrandCode;
    protected $filterCategoryCode;
    protected $filterPeriod;

    public function __construct($filterBrandCode = null, $filterCategoryCode = null, $filterPeriod = null)
    {
        $this->filterBrandCode = $filterBrandCode;
        $this->filterCategoryCode = $filterCategoryCode;
        $this->filterPeriod = $filterPeriod;
    }

    public function download(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Limit Merek');

        // 1. Tulis Judul Laporan yang Mewah
        $sheet->setCellValue('A1', 'LAPORAN DETAIL LIMIT ANGGARAN MEREK');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('2563EB'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $periodStr = $this->filterPeriod ?: 'Semua Periode';
        $sheet->setCellValue('A2', 'Periode Laporan: ' . $periodStr);
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('64748B'));
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A3', 'Tanggal Unduh: ' . date('d-m-Y H:i:s'));
        $sheet->mergeCells('A3:H3');
        $sheet->getStyle('A3')->getFont()->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('64748B'));
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Baris kosong pembatas
        $sheet->getRowDimension(4)->setRowHeight(15);

        // 2. Set Header Tabel
        $headers = [
            'A5' => 'KATEGORI BEBAN',
            'B5' => 'KODE MEREK',
            'C5' => 'NAMA MEREK',
            'D5' => 'PERIODE',
            'E5' => 'LIMIT ANGGARAN (Rp)',
            'F5' => 'REALISASI BEBAN (Rp)',
            'G5' => 'SISA ANGGARAN (Rp)',
            'H5' => 'STATUS PENGGUNAAN'
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Style Header (Sleek deep blue)
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 10
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'] // Deep Navy
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ];
        $sheet->getStyle('A5:H5')->applyFromArray($headerStyle);
        $sheet->getRowDimension(5)->setRowHeight(25);

        // 3. Ambil data limit dari database sesuai filter aktif
        $limits = BrandExpenseLimit::with(['brand.category'])
            ->when($this->filterBrandCode, function ($q) {
                $q->where('brand_code', $this->filterBrandCode);
            })
            ->when($this->filterCategoryCode, function ($q) {
                $q->whereHas('brand', function($b) {
                    $b->where('category_code', $this->filterCategoryCode);
                });
            })
            ->when($this->filterPeriod, function ($q) {
                $q->where('period', $this->filterPeriod);
            })
            ->orderBy('brand_code', 'asc')
            ->get();

        $rowIdx = 6;
        $totalLimit = 0;
        $totalSpent = 0;

        // Border style untuk tabel data
        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E2E8F0'] // Slate 200
                ]
            ]
        ];

        foreach ($limits as $limit) {
            $rawBrandCode = trim(explode(' ', $limit->brand_code)[0]);
            
            // Recalculate spent dynamically
            $spent = (float) Expense::where(function($q) use ($rawBrandCode) {
                    $q->where('brand_code', $rawBrandCode)
                      ->orWhere('brand_code', 'like', $rawBrandCode . ' %')
                      ->orWhere('brand_code', 'like', $rawBrandCode . '%');
                })
                ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$limit->period])
                ->where('status', '!=', 'rejected')
                ->sum('amount');

            $limitAmount = (float) $limit->limit_amount;
            $remaining = $limitAmount - $spent;
            
            // Tentukan status string pemakaian
            if ($limitAmount <= 0) {
                $statusStr = 'Tanpa Anggaran (Rp 0)';
            } elseif ($spent > $limitAmount) {
                $statusStr = 'OVERLIMIT';
            } else {
                $percentage = ($spent / $limitAmount) * 100;
                $statusStr = number_format($percentage, 1, ',', '.') . '% Terpakai';
            }

            // Tulis baris data
            $categoryName = $limit->brand && $limit->brand->category ? $limit->brand->category->code . ' - ' . $limit->brand->category->name : '-';
            $sheet->setCellValue('A' . $rowIdx, $categoryName);
            $sheet->setCellValue('B' . $rowIdx, $limit->brand_code);
            $sheet->setCellValue('C' . $rowIdx, $limit->brand ? $limit->brand->name : '-');
            $sheet->setCellValue('D' . $rowIdx, $limit->period);
            
            $sheet->setCellValue('E' . $rowIdx, $limitAmount);
            $sheet->setCellValue('F' . $rowIdx, $spent);
            $sheet->setCellValue('G' . $rowIdx, $remaining);
            $sheet->setCellValue('H' . $rowIdx, $statusStr);

            // Format cell sebagai angka mata uang rupiah
            $sheet->getStyle('E' . $rowIdx . ':G' . $rowIdx)->getNumberFormat()->setFormatCode('"Rp" #,##0');

            // Format alignment
            $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('B' . $rowIdx . ':D' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Style warning jika overlimit
            if ($limitAmount > 0 && $spent > $limitAmount) {
                $sheet->getStyle('H' . $rowIdx)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('EF4444'));
                $sheet->getStyle('F' . $rowIdx)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('EF4444'));
            } else {
                $sheet->getStyle('H' . $rowIdx)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('10B981'));
            }

            $totalLimit += $limitAmount;
            $totalSpent += $spent;

            $sheet->getStyle('A' . $rowIdx . ':H' . $rowIdx)->applyFromArray($borderStyle);
            $sheet->getRowDimension($rowIdx)->setRowHeight(20);
            $rowIdx++;
        }

        // 4. Baris Summary Total
        $sheet->mergeCells('A' . $rowIdx . ':D' . $rowIdx);
        $sheet->setCellValue('A' . $rowIdx, 'TOTAL KESELURUHAN');
        $sheet->setCellValue('E' . $rowIdx, $totalLimit);
        $sheet->setCellValue('F' . $rowIdx, $totalSpent);
        $sheet->setCellValue('G' . $rowIdx, $totalLimit - $totalSpent);

        $summaryStyle = [
            'font' => [
                'bold' => true,
                'size' => 10
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F1F5F9'] // Slate 100
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'] // Slate 400
                ]
            ]
        ];
        
        $sheet->getStyle('A' . $rowIdx . ':H' . $rowIdx)->applyFromArray($summaryStyle);
        $sheet->getStyle('E' . $rowIdx . ':G' . $rowIdx)->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($rowIdx)->setRowHeight(22);

        // Auto size columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Detail_Laporan_Limit_Anggaran_Merek_' . ($this->filterPeriod ?: 'All') . '.xlsx';

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="' . $filename . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
