<?php

namespace App\Exports;

use App\Models\Employee;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class DeductionTemplateExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        $employees = Employee::where('is_active', true)->with('user')->get();
        $rows = [];
        foreach ($employees as $emp) {
            $rows[] = [
                $emp->employee_code,
                $emp->user?->name ?? '-',
                0, // Claim SP Axis (C)
                0, // Claim SP XL (D)
                0, // Claim SP Indosat (E)
                0, // Claim SP Smartfren (F)
                0, // Claim SP Telkomsel (G)
                0, // Potongan Audit Gudang (H)
                0, // Potongan Audit Mandiri (I)
                0, // Potongan Audit Sales Area (J)
                0, // Potongan Koperasi (Kasbon) (K)
                0, // Potongan Koperasi PPH21 (L)
                0  // Lain-Lain (Deduction) (M)
            ];
        }
        return $rows;
    }

    public function headings(): array
    {
        return [
            'Kode Karyawan',
            'Nama Karyawan',
            'Claim SP Axis',
            'Claim SP XL',
            'Claim SP Indosat',
            'Claim SP Smartfren',
            'Claim SP Telkomsel',
            'Potongan Audit Gudang',
            'Potongan Audit Mandiri',
            'Potongan Audit Sales Area',
            'Potongan Koperasi (Kasbon)',
            'Potongan Koperasi PPH21',
            'Lain-Lain (Deduction)',
        ];
    }

    public function title(): string
    {
        return 'Template Pengurangan';
    }
}
