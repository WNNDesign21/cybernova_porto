<?php

namespace App\Exports;

use App\Models\Outlet;
use App\Models\Position;
use App\Models\Employee;
use App\Models\KpiProductTarget;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KpiProductTargetDataExport implements WithMultipleSheets
{
    protected int $month;
    protected int $year;

    public function __construct(int $month, int $year)
    {
        $this->month = $month;
        $this->year  = $year;
    }

    public function sheets(): array
    {
        return [
            'FORM_TARGET_PRODUK' => new KpiProductTargetMainDataSheetExport($this->month, $this->year),
            'REF_DATA'           => new KpiProductTargetRefDataSheetExport(),
        ];
    }
}

class KpiProductTargetMainDataSheetExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    protected int $month;
    protected int $year;

    public function __construct(int $month, int $year)
    {
        $this->month = $month;
        $this->year  = $year;
    }

    public function title(): string
    {
        return 'FORM_TARGET_PRODUK';
    }

    public function headings(): array
    {
        return [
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
        ];
    }

    public function array(): array
    {
        $outlets   = Outlet::select('id', 'code', 'name')->get();
        $positions = Position::select('id', 'title')->get();
        $employees = Employee::select('id', 'employee_code', 'nik')->get();

        $periodStr = sprintf('%04d-%02d', $this->year, $this->month);

        $targets = KpiProductTarget::where('period_month', $periodStr)->get();

        $rows = [];

        foreach ($targets as $t) {
            $otIds  = is_array($t->outlets_json) ? $t->outlets_json : ($t->scope_outlet_id ? [$t->scope_outlet_id] : []);
            $posIds = is_array($t->positions_json) ? $t->positions_json : ($t->scope_position_id ? [$t->scope_position_id] : []);
            $empIds = is_array($t->employees_json) ? $t->employees_json : ($t->scope_employee_id ? [$t->scope_employee_id] : []);

            $otCodes   = !empty($otIds) ? $outlets->whereIn('id', array_map('intval', $otIds))->pluck('code')->implode(', ') : '';
            $posTitles = !empty($posIds) ? $positions->whereIn('id', array_map('intval', $posIds))->pluck('title')->implode(', ') : '';
            $empCodes  = !empty($empIds) ? $employees->whereIn('id', array_map('intval', $empIds))->pluck('employee_code')->implode(', ') : '';

            $scopeText = 'Global';
            if (!empty($empCodes)) {
                $scopeText = 'Per Staf';
            } elseif (!empty($otCodes)) {
                $scopeText = 'Per Cabang';
            } elseif (!empty($posTitles)) {
                $scopeText = 'Per Jabatan';
            }

            // Pisahkan product_keywords jika ada kode & nama
            $rawKeywords = $t->product_keywords ?? '';
            $codeStr = '';
            $nameStr = $rawKeywords;

            if (preg_match('/^\[(.*?)\]\s*(.*)$/', $rawKeywords, $m)) {
                $codeStr = $m[1];
                $nameStr = $m[2];
            } elseif (str_contains($rawKeywords, ',')) {
                $parts = array_map('trim', explode(',', $rawKeywords, 2));
                $codeStr = $parts[0] ?? '';
                $nameStr = $parts[1] ?? '';
            }

            $cbType = 'Tanpa Cashback';
            if ($t->cashback_type === 'flat_per_qty') {
                $cbType = 'Flat Per Qty (Rp/Pcs)';
            } elseif ($t->cashback_type === 'pct_per_amount') {
                $cbType = 'Persentase Per Omset (%)';
            } elseif ($t->cashback_type === 'tiered') {
                $cbType = 'Bertingkat (Tiered)';
            }

            $rows[] = [
                $t->target_name,
                $codeStr,
                $nameStr,
                $scopeText,
                $otCodes,
                $posTitles,
                $empCodes,
                (int)($t->min_qty ?? 0),
                (float)($t->min_amount ?? 0),
                (int)($t->target_qty ?? 0),
                (float)($t->target_amount ?? 0),
                $cbType,
                (float)($t->cashback_flat_per_qty ?? 0),
                (float)($t->cashback_pct_per_amount ?? 0),
                (float)($t->cashback_limit_amount ?? 0),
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
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0284C7'],
                ],
            ],
        ];
    }
}

class KpiProductTargetRefDataSheetExport implements FromArray, WithHeadings, ShouldAutoSize, WithTitle, WithStyles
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
        $products  = \App\Models\ProductCatalog::select('item_code', 'item_name')->limit(300)->get();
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
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '334155'],
                ],
            ],
        ];
    }
}
