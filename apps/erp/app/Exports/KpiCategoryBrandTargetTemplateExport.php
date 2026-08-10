<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KpiCategoryBrandTargetTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function headings(): array
    {
        return [
            'Judul Target',
            'Kode Cabang / Outlet',
            'Jabatan / Role',
            'Tipe Target',
            'Daftar Jenis / Merek Barang',
            'Target Qty (Pcs)',
            'Target Nominal (Rp)',
            'Growth (%)',
            'Bonus per Pcs (Rp)',
            'Max Bonus per Pcs (Rp)',
            'Bonus Persentase (%)',
            'Max Bonus Persentase (Rp)',
        ];
    }

    public function array(): array
    {
        // Ambil data real dari database untuk contoh di template Excel
        $outlets = \App\Models\Outlet::pluck('code')->take(2)->implode(', ');
        $positions = \App\Models\Position::pluck('title')->take(2)->implode(', ');
        $brands = \App\Models\ProductCatalog::whereNotNull('category')->pluck('category')->unique()->take(2)->implode(', ');

        return [
            [
                'Target Merek Barang Pilihan',
                $outlets ?: 'TKCAB02, TKCAB03',
                $positions ?: 'ADMIN, CUSTOMER SERVICE',
                'Merek Barang',
                $brands ?: 'VOUCHER, PULSA',
                200,
                10000000,
                10,
                2000,
                1000000,
                0,
                0,
            ]
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '059669'],
                ],
            ],
        ];
    }
}

