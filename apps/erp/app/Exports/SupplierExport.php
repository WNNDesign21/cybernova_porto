<?php

namespace App\Exports;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SupplierExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        return Supplier::orderBy('code')->get();
    }

    public function headings(): array
    {
        return [
            'Kode Supplier',
            'Nama Supplier',
            'No. Telepon / WA',
            'Alamat',
            'Bank',
            'No. Rekening',
            'Keterangan',
            'Status',
        ];
    }

    public function map($supplier): array
    {
        return [
            $supplier->code,
            $supplier->name,
            $supplier->phone ?: '-',
            $supplier->address ?: '-',
            $supplier->bank_name ?: '-',
            $supplier->bank_account_no ?: '-',
            $supplier->description ?: '-',
            $supplier->is_active ? 'AKTIF' : 'NONAKTIF',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
