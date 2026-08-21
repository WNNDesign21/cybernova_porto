<?php

namespace App\Exports;

use App\Models\Outlet;
use App\Models\Position;
use App\Models\KpiCategoryBrandTarget;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KpiCategoryBrandTargetDataExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    protected int $month;
    protected int $year;

    public function __construct(int $month, int $year)
    {
        $this->month = $month;
        $this->year  = $year;
    }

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
        $outlets   = Outlet::select('id', 'code', 'name')->get();
        $positions = Position::select('id', 'title')->get();

        $periodDate = \Carbon\Carbon::create($this->year, $this->month, 1)->startOfMonth();

        $targets = \App\Models\OutletProductTarget::whereYear('target_month', $this->year)
            ->whereMonth('target_month', $this->month)
            ->get();

        $rows = [];

        foreach ($targets as $t) {
            $otIds  = is_array($t->outlets_json) ? $t->outlets_json : ($t->outlet_id ? [$t->outlet_id] : []);
            $posIds = is_array($t->positions_json) ? $t->positions_json : ($t->position_id ? [$t->position_id] : []);
            $items  = is_array($t->items_json) ? $t->items_json : [];

            $otCodes   = !empty($otIds) ? $outlets->whereIn('id', array_map('intval', $otIds))->pluck('code')->implode(', ') : '';
            $posTitles = !empty($posIds) ? $positions->whereIn('id', array_map('intval', $posIds))->pluck('title')->implode(', ') : '';
            $itemsStr  = implode(', ', $items);

            $targetTypeLabel = ($t->target_type === 'brand') ? 'Merek Barang' : 'Jenis Barang';

            $rows[] = [
                $t->title_target ?: $t->target_name,
                $otCodes,
                $posTitles,
                $targetTypeLabel,
                $itemsStr,
                (int)($t->target_qty ?? 0),
                (float)($t->target_amount ?? 0),
                (float)($t->growth_pct ?? 0),
                (float)($t->bonus_per_qty ?? 0),
                (float)($t->max_bonus_qty_amount ?? 0),
                (float)($t->bonus_pct_amount ?? 0),
                (float)($t->max_bonus_pct_amount ?? 0),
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
                    'startColor' => ['rgb' => '059669'],
                ],
            ],
        ];
    }
}
