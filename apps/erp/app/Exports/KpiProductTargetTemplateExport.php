<?php

namespace App\Exports;

use App\Models\Outlet;
use App\Models\Position;
use App\Models\Employee;
use App\Models\ProductCatalog;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class KpiProductTargetTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            'FORM_TARGET_PRODUK' => new KpiProductTargetMainSheetExport(),
            'REF_DATA'           => new KpiProductTargetRefSheetExport(),
        ];
    }
}

class KpiProductTargetMainSheetExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    public function title(): string
    {
        return 'FORM_TARGET_PRODUK';
    }

    public function headings(): array
    {
        return [
            // Header Form Input (A - O)
            'Judul Target Produk',
            'Kode Produk',
            'Nama Produk Target',
            'Cakupan (Scope)',
            'Kode Cabang / Outlet',
            'Jabatan / Role',
            'Daftar Karyawan',
            'Syarat Min. Qty',
            'Syarat Min. Nominal (Rp)',
            'Target Qty (Pcs)',
            'Target Nominal (Rp)',
            'Tipe Bonus/Cashback',
            'Nilai Flat (Rp/Pcs)',
            'Nilai Persentase (%)',
            'Maksimal Bonus (Rp)',

            // Separator Kosong (P)
            '',

            // Header Panel Panduan (Q - U)
            '📘 PANDUAN PENGGUNAAN & MANAJEMEN TARGET',
            '',
            '',
            '',
            ''
        ];
    }

    public function array(): array
    {
        // Baris 1: Contoh Isian Real-time (Row Index 2 di Sheet Excel)
        $sampleOutlet   = Outlet::pluck('code')->first() ?: 'TKCAB02';
        $samplePosition = Position::pluck('title')->first() ?: 'FRONTLINER';
        $sampleProduct  = ProductCatalog::select('item_code', 'item_name')->first();
        $sampleEmp      = Employee::pluck('employee_code')->first() ?: 'MS101';

        $prodCode = $sampleProduct->item_code ?? 'PRD-001';
        $prodName = $sampleProduct->item_name ?? 'VOUCHER AXIS 2GB';

        return [
            [
                // Form Input (A - O)
                'Target Promo ' . $prodName,
                $prodCode,
                $prodName,
                'Per Cabang',
                $sampleOutlet,
                $samplePosition,
                $sampleEmp,
                10,
                500000,
                50,
                2500000,
                'Flat Per Qty (Rp/Pcs)',
                2000,
                0,
                500000,

                // Separator Kosong (P)
                '',

                // Content Panel Panduan (Q - U)
                '📌 CARA MEMILIH DATA (NATIVE DROPDOWN EXCEL)',
                '',
                '',
                '',
                ''
            ]
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Header Form (A1:O1)
            'A1:O1' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0F172A'], // Dark Slate
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            // Header Panduan (Q1:U1)
            'Q1:U1' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0284C7'], // Sky Blue Accent
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Merge Header Panduan Q1:U1
                $sheet->mergeCells('Q1:U1');
                $sheet->getRowDimension(1)->setRowHeight(32);

                // --- DATA VALIDATION DROPDOWN (BARIS 2 HINGGA BARIS 500) ---
                // Scope (Kolom D) -> REF_DATA!F$2:F$5
                $validationScope = $sheet->getCell('D2')->getDataValidation();
                $validationScope->setType(DataValidation::TYPE_LIST);
                $validationScope->setErrorStyle(DataValidation::STYLE_INFORMATION);
                $validationScope->setAllowBlank(true);
                $validationScope->setShowInputMessage(true);
                $validationScope->setShowErrorMessage(true);
                $validationScope->setShowDropDown(true);
                $validationScope->setFormula1("REF_DATA!\$F\$2:\$F\$5");

                // Bonus Type (Kolom L) -> REF_DATA!G$2:G$4
                $validationBonus = $sheet->getCell('L2')->getDataValidation();
                $validationBonus->setType(DataValidation::TYPE_LIST);
                $validationBonus->setErrorStyle(DataValidation::STYLE_INFORMATION);
                $validationBonus->setAllowBlank(true);
                $validationBonus->setShowInputMessage(true);
                $validationBonus->setShowErrorMessage(true);
                $validationBonus->setShowDropDown(true);
                $validationBonus->setFormula1("REF_DATA!\$G\$2:\$G\$4");

                // Copy validation rules to rows 2..300
                for ($row = 2; $row <= 300; $row++) {
                    $sheet->getCell("D{$row}")->setDataValidation(clone $validationScope);
                    $sheet->getCell("L{$row}")->setDataValidation(clone $validationBonus);
                }

                // --- TAMPILAN ELEGAN PANEL PANDUAN DI KOLOM Q - U ---
                $guides = [
                    ['📌 1. CARA PENGISIAN PRODUK & SCOPE:', '', '', '', ''],
                    ['• Kolom B (Kode Produk)', ': Ketik kode barang atau lihat daftar master di sheet REF_DATA.', '', '', ''],
                    ['• Kolom C (Nama Produk)', ': Ketik nama barang atau copy-paste dari sheet REF_DATA.', '', '', ''],
                    ['• Kolom D (Cakupan)', ': Klik Dropdown: Global, Per Cabang, Per Jabatan, atau Per Karyawan.', '', '', ''],
                    ['• Kolom E (Kode Cabang)', ': Isi kode cabang dipisah koma jika multi cabang (misal: TKCAB02, TKCAB03).', '', '', ''],
                    ['• Kolom F (Jabatan)', ': Isi jabatan dipisah koma (misal: FRONTLINER, KASIR).', '', '', ''],
                    ['• Kolom G (Karyawan)', ': Isi NIK / Kode Karyawan dipisah koma (misal: MS101, MS102).', '', '', ''],
                    ['', '', '', '', ''],
                    ['📌 2. KETERANGAN KONDISI SYARAT & BONUS:', '', '', '', ''],
                    ['• Syarat Min. Qty & Nominal', ': Angka pencapaian minimal sebelum bonus mulai dihitung (Isi 0 jika tanpa syarat).', '', '', ''],
                    ['• Tipe Bonus/Cashback', ': Klik Dropdown: Tanpa Bonus, Flat Per Qty (Rp/Pcs), atau Persentase Omset (%).', '', '', ''],
                    ['• Maksimal Bonus (Capping)', ': Batas maksimal rupiah bonus yang bisa diterima (Isi 0 jika tidak dibatasi).', '', '', ''],
                    ['', '', '', '', ''],
                    ['💡 TABEL CONTOH KASUS PENGISIAN:', '', '', '', ''],
                    ['Judul Target', 'Produk', 'Cakupan', 'Syarat & Target', 'Bonus'],
                    ['Promo Voucher Merdeka', '[PRD-01] Axis 2GB', 'Per Cabang (TKCAB02)', 'Min: 10 Pcs | Target: 50 Pcs', 'Flat Rp 2.000 / Pcs'],
                    ['Promo Perdana Smartfren', '[PRD-05] Smartfren 5GB', 'Global (Semua Cabang)', 'Min: Rp 500rb | Target: Rp 2jt', 'Persentase 2.5% Omset'],
                ];

                $rIndex = 3;
                foreach ($guides as $gRow) {
                    $sheet->setCellValue("Q{$rIndex}", $gRow[0]);
                    $sheet->setCellValue("R{$rIndex}", $gRow[1]);
                    $sheet->setCellValue("S{$rIndex}", $gRow[2]);
                    $sheet->setCellValue("T{$rIndex}", $gRow[3]);
                    $sheet->setCellValue("U{$rIndex}", $gRow[4]);

                    if (str_contains($gRow[0], '📌') || str_contains($gRow[0], '💡')) {
                        $sheet->getStyle("Q{$rIndex}:U{$rIndex}")->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('0F172A'));
                    }
                    $rIndex++;
                }

                // Styling batas panel panduan
                $sheet->getStyle('Q1:U30')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
                $sheet->getStyle('Q1:Q30')->getBorders()->getLeft()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
            },
        ];
    }
}

class KpiProductTargetRefSheetExport implements FromArray, WithHeadings, ShouldAutoSize, WithTitle, WithStyles
{
    public function title(): string
    {
        return 'REF_DATA';
    }

    public function headings(): array
    {
        return [
            'Master Produk (Kode & Nama)',
            'Master Outlet (Kode & Nama)',
            'Master Jabatan',
            'Master Karyawan (Kode & Nama)',
            'Sumber Data',
            'Cakupan (Scope)',
            'Skema Bonus',
        ];
    }

    public function array(): array
    {
        $products  = ProductCatalog::select('item_code', 'item_name')->limit(300)->get();
        $outlets   = Outlet::select('code', 'name')->get();
        $positions = Position::pluck('title');
        $employees = Employee::select('employee_code', 'nik')->limit(300)->get();

        $scopes = ['Global (Semua Cabang & Karyawan)', 'Per Cabang', 'Per Jabatan', 'Per Karyawan'];
        $bonusTypes = ['Tanpa Bonus', 'Flat Per Qty (Rp/Pcs)', 'Persentase Omset (%)'];
        $dataSources = ['IPOS Detail Produk', 'Otomax'];

        $maxRows = max(count($products), count($outlets), count($positions), count($employees), 10);
        $rows = [];

        for ($i = 0; $i < $maxRows; $i++) {
            $p = $products[$i] ?? null;
            $o = $outlets[$i] ?? null;
            $e = $employees[$i] ?? null;

            $rows[] = [
                $p ? "[{$p->item_code}] {$p->item_name}" : '',
                $o ? "[{$o->code}] {$o->name}" : '',
                $positions[$i] ?? '',
                $e ? "[{$e->employee_code}]" : '',
                $dataSources[$i] ?? '',
                $scopes[$i] ?? '',
                $bonusTypes[$i] ?? '',
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '334155'], // Slate 700
                ],
            ],
        ];
    }
}
