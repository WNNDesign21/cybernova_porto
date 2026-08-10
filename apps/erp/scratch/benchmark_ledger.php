<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SalesSummary;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\DailySalesItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// Ambil tanggal filter seperti di screenshot (Februari 2026)
$startDate = Carbon::parse('2026-02-01');
$endDate = Carbon::parse('2026-02-28');
$period = 'monthly';
$year = 2026;
$filterFromMonth = 2;
$filterFromYear = 2026;

echo "=== MEMULAI BENCHMARK BUKU BESAR (Februari 2026) ===\n\n";

// --- VERSI LAMA ---
function getLedgerDataOld($startDate, $endDate, $period, $year, $filterFromMonth, $filterFromYear) {
    $ledgerEntries = [];

    // 1. Sales inflows
    $qRawSales = SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
        ->with(['outlet', 'employee']);
    $rawSales = $qRawSales->get();

    // Daily sales breakdowns
    $rawBreakdowns = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
        ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()])
        ->select(
            'daily_sales_reports.date',
            'daily_sales_items.sales_code',
            DB::raw("SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba"),
            DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba"),
            DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba")
        )
        ->groupBy('daily_sales_reports.date', 'daily_sales_items.sales_code')
        ->get();

    $registeredCodes = \App\Models\Employee::whereNotNull('employee_code')
        ->pluck('employee_code')
        ->map(fn ($c) => strtolower(trim($c)))
        ->flip()
        ->toArray();

    $breakdowns = [];
    foreach ($rawBreakdowns as $item) {
        $dateStr  = $item->date instanceof Carbon ? $item->date->toDateString() : Carbon::parse($item->date)->toDateString();
        $origCode = strtolower(trim($item->sales_code));
        $empCode  = isset($registeredCodes[$origCode]) ? $origCode : 'ms000';
        $key      = $dateStr . '_' . $empCode;

        if (!isset($breakdowns[$key])) {
            $breakdowns[$key] = ['ipos_laba' => 0.0, 'otomax_laba' => 0.0, 'tarik_tunai_laba' => 0.0];
        }
        $breakdowns[$key]['ipos_laba']       += (float) $item->ipos_laba;
        $breakdowns[$key]['otomax_laba']      += (float) $item->otomax_laba;
        $breakdowns[$key]['tarik_tunai_laba'] += (float) $item->tarik_tunai_laba;
    }

    foreach ($rawSales as $sale) {
        $empCode  = strtolower(trim($sale->employee->employee_code ?? ''));
        $key      = $sale->date->toDateString() . '_' . $empCode;
        $bd       = $breakdowns[$key] ?? null;

        $iposVal       = $bd ? (float) $bd['ipos_laba']        : 0.0;
        $otomaxVal     = $bd ? (float) $bd['otomax_laba']      : 0.0;
        $tarikTunaiVal = $bd ? (float) $bd['tarik_tunai_laba'] : 0.0;
        $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

        $ledgerEntries[] = [
            'date'               => $sale->date->toDateString(),
            'type'               => 'inflow',
            'category'           => 'Penerimaan Penjualan',
            'reference'          => 'SALES-' . $sale->outlet->code,
            'description'        => 'Omzet Harian Outlet ' . $sale->outlet->name,
            'amount'             => $iposVal + $otomaxVal + $tarikTunaiVal + $lainVal,
            'ipos_amount'        => $iposVal,
            'otomax_amount'      => $otomaxVal,
            'tarik_tunai_amount' => $tarikTunaiVal,
            'lain_amount'        => $lainVal,
            'brand_and_category' => 'OMSET',
            'allocation'         => $sale->outlet->name,
        ];
    }

    // Historical records
    $histSalesQuery = SalesSummary::where('date', '<', $startDate->toDateString())
        ->with(['outlet', 'employee'])
        ->orderBy('date', 'desc');
    $histSalesRecords = $histSalesQuery->limit(50)->get();

    $histSalesDates = $histSalesRecords->pluck('date')->map(fn($d) => $d->toDateString())->unique()->toArray();
    $histBreakdowns = [];
    if (!empty($histSalesDates)) {
        $histRawBreakdowns = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereIn('daily_sales_reports.date', $histSalesDates)
            ->select(
                'daily_sales_reports.date',
                'daily_sales_items.sales_code',
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba"),
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba"),
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba")
            )
            ->groupBy('daily_sales_reports.date', 'daily_sales_items.sales_code')
            ->get();

        foreach ($histRawBreakdowns as $item) {
            $dateStr = $item->date instanceof Carbon ? $item->date->toDateString() : Carbon::parse($item->date)->toDateString();
            $origCode = strtolower(trim($item->sales_code));
            $empCode = isset($registeredCodes[$origCode]) ? $origCode : 'ms000';
            $key = $dateStr . '_' . $empCode;

            if (!isset($histBreakdowns[$key])) {
                $histBreakdowns[$key] = ['ipos_laba' => 0.0, 'otomax_laba' => 0.0, 'tarik_tunai_laba' => 0.0];
            }
            $histBreakdowns[$key]['ipos_laba']       += (float) $item->ipos_laba;
            $histBreakdowns[$key]['otomax_laba']      += (float) $item->otomax_laba;
            $histBreakdowns[$key]['tarik_tunai_laba'] += (float) $item->tarik_tunai_laba;
        }
    }

    $histInflowDetails = [];
    foreach ($histSalesRecords as $sale) {
        $empCode  = strtolower(trim($sale->employee->employee_code ?? ''));
        $key      = $sale->date->toDateString() . '_' . $empCode;
        $bd       = $histBreakdowns[$key] ?? null;

        $iposVal       = $bd ? (float) $bd['ipos_laba']        : 0.0;
        $otomaxVal     = $bd ? (float) $bd['otomax_laba']      : 0.0;
        $tarikTunaiVal = $bd ? (float) $bd['tarik_tunai_laba'] : 0.0;
        $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

        $filenames = \DB::table('daily_sales_reports')
            ->whereDate('date', $sale->date->toDateString())
            ->pluck('filename')
            ->unique()
            ->implode(', ');

        $histInflowDetails[] = [
            'date'        => $sale->date->toDateString(),
            'outlet_name' => $sale->outlet->name ?? 'Cabang',
            'ipos'        => $iposVal,
            'otomax'      => $otomaxVal,
            'tarik_tunai' => $tarikTunaiVal,
            'lain'        => $lainVal,
            'total'       => $sale->total_laba,
            'filenames'   => $filenames ?: 'Input Manual/Lainnya',
        ];
    }

    return [
        'entries' => $ledgerEntries,
        'histDetails' => $histInflowDetails
    ];
}

// --- VERSI BARU (DENGAN OPTIMASI QUERY) ---
function getLedgerDataNew($startDate, $endDate, $period, $year, $filterFromMonth, $filterFromYear) {
    $ledgerEntries = [];

    // 1. Sales inflows (Eager load employee.user)
    $qRawSales = SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
        ->with(['outlet', 'employee.user']);
    $rawSales = $qRawSales->get();

    // Daily sales breakdowns (Optimized using reportIds lookup)
    $reportIds = \DB::table('daily_sales_reports')
        ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
        ->pluck('id')
        ->toArray();

    $rawBreakdowns = collect();
    if (!empty($reportIds)) {
        $rawBreakdowns = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereIn('daily_sales_items.daily_sales_report_id', $reportIds)
            ->select(
                'daily_sales_reports.date',
                'daily_sales_items.sales_code',
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba"),
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba"),
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba")
            )
            ->groupBy('daily_sales_reports.date', 'daily_sales_items.sales_code')
            ->get();
    }

    $registeredCodes = \App\Models\Employee::whereNotNull('employee_code')
        ->pluck('employee_code')
        ->map(fn ($c) => strtolower(trim($c)))
        ->flip()
        ->toArray();

    $breakdowns = [];
    foreach ($rawBreakdowns as $item) {
        $dateStr  = $item->date instanceof Carbon ? $item->date->toDateString() : Carbon::parse($item->date)->toDateString();
        $origCode = strtolower(trim($item->sales_code));
        $empCode  = isset($registeredCodes[$origCode]) ? $origCode : 'ms000';
        $key      = $dateStr . '_' . $empCode;

        if (!isset($breakdowns[$key])) {
            $breakdowns[$key] = ['ipos_laba' => 0.0, 'otomax_laba' => 0.0, 'tarik_tunai_laba' => 0.0];
        }
        $breakdowns[$key]['ipos_laba']       += (float) $item->ipos_laba;
        $breakdowns[$key]['otomax_laba']      += (float) $item->otomax_laba;
        $breakdowns[$key]['tarik_tunai_laba'] += (float) $item->tarik_tunai_laba;
    }

    foreach ($rawSales as $sale) {
        $empCode  = strtolower(trim($sale->employee->employee_code ?? ''));
        $key      = $sale->date->toDateString() . '_' . $empCode;
        $bd       = $breakdowns[$key] ?? null;

        $iposVal       = $bd ? (float) $bd['ipos_laba']        : 0.0;
        $otomaxVal     = $bd ? (float) $bd['otomax_laba']      : 0.0;
        $tarikTunaiVal = $bd ? (float) $bd['tarik_tunai_laba'] : 0.0;
        $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

        $ledgerEntries[] = [
            'date'               => $sale->date->toDateString(),
            'type'               => 'inflow',
            'category'           => 'Penerimaan Penjualan',
            'reference'          => 'SALES-' . $sale->outlet->code,
            'description'        => 'Omzet Harian Outlet ' . $sale->outlet->name,
            'amount'             => $iposVal + $otomaxVal + $tarikTunaiVal + $lainVal,
            'ipos_amount'        => $iposVal,
            'otomax_amount'      => $otomaxVal,
            'tarik_tunai_amount' => $tarikTunaiVal,
            'lain_amount'        => $lainVal,
            'brand_and_category' => 'OMSET',
            'allocation'         => $sale->outlet->name,
        ];
    }

    // Historical records (Eager load)
    $histSalesQuery = SalesSummary::where('date', '<', $startDate->toDateString())
        ->with(['outlet', 'employee'])
        ->orderBy('date', 'desc');
    $histSalesRecords = $histSalesQuery->limit(50)->get();

    $histSalesDates = $histSalesRecords->pluck('date')->map(fn($d) => $d->toDateString())->unique()->toArray();
    $histBreakdowns = [];
    $histFilenames = [];
    if (!empty($histSalesDates)) {
        // Batch load filenames
        $rawFilenames = \DB::table('daily_sales_reports')
            ->whereIn('date', $histSalesDates)
            ->select('date', 'filename')
            ->get()
            ->groupBy(function($r) {
                return $r->date instanceof Carbon ? $r->date->toDateString() : Carbon::parse($r->date)->toDateString();
            });
        
        foreach ($rawFilenames as $dateKey => $reports) {
            $histFilenames[$dateKey] = $reports->pluck('filename')->unique()->implode(', ');
        }

        // Batch load historical report IDs
        $histReportIds = \DB::table('daily_sales_reports')
            ->whereIn('date', $histSalesDates)
            ->pluck('id')
            ->toArray();

        if (!empty($histReportIds)) {
            $histRawBreakdowns = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                ->whereIn('daily_sales_items.daily_sales_report_id', $histReportIds)
                ->select(
                    'daily_sales_reports.date',
                    'daily_sales_items.sales_code',
                    DB::raw("SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba"),
                    DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba"),
                    DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba")
                )
                ->groupBy('daily_sales_reports.date', 'daily_sales_items.sales_code')
                ->get();

            foreach ($histRawBreakdowns as $item) {
                $dateStr = $item->date instanceof Carbon ? $item->date->toDateString() : Carbon::parse($item->date)->toDateString();
                $origCode = strtolower(trim($item->sales_code));
                $empCode = isset($registeredCodes[$origCode]) ? $origCode : 'ms000';
                $key = $dateStr . '_' . $empCode;

                if (!isset($histBreakdowns[$key])) {
                    $histBreakdowns[$key] = ['ipos_laba' => 0.0, 'otomax_laba' => 0.0, 'tarik_tunai_laba' => 0.0];
                }
                $histBreakdowns[$key]['ipos_laba']       += (float) $item->ipos_laba;
                $histBreakdowns[$key]['otomax_laba']      += (float) $item->otomax_laba;
                $histBreakdowns[$key]['tarik_tunai_laba'] += (float) $item->tarik_tunai_laba;
            }
        }
    }

    $histInflowDetails = [];
    foreach ($histSalesRecords as $sale) {
        $empCode  = strtolower(trim($sale->employee->employee_code ?? ''));
        $key      = $sale->date->toDateString() . '_' . $empCode;
        $bd       = $histBreakdowns[$key] ?? null;

        $iposVal       = $bd ? (float) $bd['ipos_laba']        : 0.0;
        $otomaxVal     = $bd ? (float) $bd['otomax_laba']      : 0.0;
        $tarikTunaiVal = $bd ? (float) $bd['tarik_tunai_laba'] : 0.0;
        $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

        $dateStr = $sale->date->toDateString();
        $filenames = $histFilenames[$dateStr] ?? 'Input Manual/Lainnya';

        $histInflowDetails[] = [
            'date'        => $dateStr,
            'outlet_name' => $sale->outlet->name ?? 'Cabang',
            'ipos'        => $iposVal,
            'otomax'      => $otomaxVal,
            'tarik_tunai' => $tarikTunaiVal,
            'lain'        => $lainVal,
            'total'       => $sale->total_laba,
            'filenames'   => $filenames,
        ];
    }

    return [
        'entries' => $ledgerEntries,
        'histDetails' => $histInflowDetails
    ];
}


// Run Benchmark
// 1. Eksekusi Versi Lama
$startOldTime = microtime(true);
$oldResult = getLedgerDataOld($startDate, $endDate, $period, $year, $filterFromMonth, $filterFromYear);
$endOldTime = microtime(true);
$oldDuration = $endOldTime - $startOldTime;

// 2. Eksekusi Versi Baru
$startNewTime = microtime(true);
$newResult = getLedgerDataNew($startDate, $endDate, $period, $year, $filterFromMonth, $filterFromYear);
$endNewTime = microtime(true);
$newDuration = $endNewTime - $startNewTime;

echo "=== HASIL BENCHMARK KECEPATAN ===\n";
echo "Waktu Eksekusi Query Lama : " . number_format($oldDuration, 4) . " detik\n";
echo "Waktu Eksekusi Query Baru : " . number_format($newDuration, 4) . " detik\n";
$improvement = ($oldDuration - $newDuration) / $oldDuration * 100;
echo "Peningkatan Kecepatan     : " . number_format($improvement, 2) . "%\n\n";

echo "=== VALIDASI INTEGRITAS DATA ===\n";
$entriesMatch = json_encode($oldResult['entries']) === json_encode($newResult['entries']);
$histMatch = json_encode($oldResult['histDetails']) === json_encode($newResult['histDetails']);

if ($entriesMatch && $histMatch) {
    echo "STATUS VALIDASI: 100% SUKSES! Data identik dan tidak ada perbedaan nominal maupun detail.\n";
} else {
    echo "STATUS VALIDASI: GAGAL! Ada perbedaan data antara versi lama dan baru.\n";
    if (!$entriesMatch) {
        echo "  - Perbedaan ditemukan pada 'entries' (ledger utama).\n";
    }
    if (!$histMatch) {
        echo "  - Perbedaan ditemukan pada 'histDetails' (data historis).\n";
    }
}
