<?php

namespace App\Exports;

use App\Models\Employee;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AllowanceTemplateExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        $employees = Employee::where('is_active', true)->with('user')->get();
        $rows = [];
        foreach ($employees as $emp) {
            $rows[] = [
                $emp->employee_code,
                $emp->user?->name ?? '-',
                0, // Bonus Program KPI Bulan (C)
                0, // Bonus Program KPI Q1 (D)
                0, // Bonus Program KPI SEMESTER (E)
                0, // Bonus Program Lain-Lain (1) (F)
                0, // Bonus Program Lain-Lain (2) (G)
                0, // Bonus Program Lain-Lain (3) (H)
                0, // Selisih Gaji (I)
                0  // Lain-Lain (Allowance) (J)
            ];
        }
        return $rows;
    }

    public function headings(): array
    {
        return [
            'Kode Karyawan',
            'Nama Karyawan',
            'Bonus Program KPI Bulan',
            'Bonus Program KPI Q1',
            'Bonus Program KPI SEMESTER',
            'Bonus Program Lain-Lain (1)',
            'Bonus Program Lain-Lain (2)',
            'Bonus Program Lain-Lain (3)',
            'Selisih Gaji',
            'Lain-Lain (Allowance)',
        ];
    }

    public function title(): string
    {
        return 'Template Penambahan';
    }
}
