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

$startDate = Carbon::parse('2026-02-01');
$endDate = Carbon::parse('2026-07-31');
$period = 'monthly';
$year = 2026;
$filterFromMonth = 2;
$filterFromYear = 2026;
$outletId = null;

echo "=== BENCHMARK LIGHTWEIGHT PAGINATION VS FULL LOAD (6 BULAN) ===\n\n";

// --- VERSI LAMA: FULL LOAD (Tarik Semua Detail + Relasi) ---
$t0 = microtime(true);

$qRawSales = SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
    ->with(['outlet', 'employee.user']);
$rawSales = $qRawSales->get();

$reportIds = DB::table('daily_sales_reports')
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

$ledgerEntriesOld = [];
foreach ($rawSales as $sale) {
    $empCode  = strtolower(trim($sale->employee->employee_code ?? ''));
    $key      = $sale->date->toDateString() . '_' . $empCode;
    $bd       = $breakdowns[$key] ?? null;

    $iposVal       = $bd ? (float) $bd['ipos_laba']        : 0.0;
    $otomaxVal     = $bd ? (float) $bd['otomax_laba']      : 0.0;
    $tarikTunaiVal = $bd ? (float) $bd['tarik_tunai_laba'] : 0.0;
    $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

    $ledgerEntriesOld[] = [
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

$filteredLedgerOld = collect($ledgerEntriesOld)->sortByDesc('date')->values()->all();
$slicedOld = array_slice($filteredLedgerOld, 0, 50);

$t1 = microtime(true);
$durationOld = $t1 - $t0;
echo "1. Versi Lama (Full Load): " . number_format($durationOld, 4) . " detik (Memory Peak: " . number_format(memory_get_peak_usage() / 1024 / 1024, 2) . " MB)\n";

// --- VERSI BARU: LIGHTWEIGHT PAGINATION (Tarik Metadata -> Paginate -> Load Detail 50) ---
gc_collect_cycles();
$t2 = microtime(true);

// A. Tarik Metadata Penjualan (Sangat Ringan)
$qMetaSales = SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
    ->select('id', 'date', 'total_laba', 'outlet_id', 'employee_id');
$metaSales = $qMetaSales->get();

$metaEntries = [];
foreach ($metaSales as $sale) {
    $metaEntries[] = [
        'id'          => $sale->id,
        'date'        => $sale->date->toDateString(),
        'type'        => 'inflow',
        'amount'      => (float) $sale->total_laba,
        'outlet_id'   => $sale->outlet_id,
        'employee_id' => $sale->employee_id,
    ];
}

// B. Lakukan Sorting & Slice Paginasi pada Metadata
$sortedMeta = collect($metaEntries)->sortByDesc('date')->values()->all();
$slicedMeta = array_slice($sortedMeta, 0, 50);

// C. Tarik Detail Transaksi Hanya Untuk 50 Baris Terpilih
$salesIds = [];
foreach ($slicedMeta as $m) {
    if ($m['type'] === 'inflow') $salesIds[] = $m['id'];
}

$activeSales = collect();
if (!empty($salesIds)) {
    $activeSales = SalesSummary::whereIn('id', $salesIds)
        ->with(['outlet', 'employee.user'])
        ->get()
        ->keyBy('id');
}

// D. Tarik Breakdown Hanya Untuk Tanggal dari 50 Baris Terpilih
$activeDates = collect($slicedMeta)->pluck('date')->unique()->toArray();
$reportIdsNew = DB::table('daily_sales_reports')
    ->whereIn('date', $activeDates)
    ->pluck('id')
    ->toArray();

$reportDatesNew = DB::table('daily_sales_reports')
    ->whereIn('date', $activeDates)
    ->pluck('date', 'id')
    ->map(fn($d) => Carbon::parse($d)->toDateString())
    ->toArray();

$breakdownsNew = [];
if (!empty($reportIdsNew)) {
    // Kita gunakan cache di sini untuk report ID yang aktif
    $missingIds = [];
    $cached = [];
    foreach ($reportIdsNew as $id) {
        $val = \Illuminate\Support\Facades\Cache::get("ledger_breakdown_rep_{$id}");
        if ($val !== null) {
            $cached[$id] = $val;
        } else {
            $missingIds[] = $id;
        }
    }

    if (!empty($missingIds)) {
        $raw = DailySalesItem::whereIn('daily_sales_report_id', $missingIds)
            ->select(
                'daily_sales_report_id',
                'sales_code',
                DB::raw("SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba"),
                DB::raw("SUM(CASE WHEN type = 'TRXX' THEN laba ELSE 0.0 END) as otomax_laba"),
                DB::raw("SUM(CASE WHEN type = 'TARIK_TUNAI' THEN laba ELSE 0.0 END) as tarik_tunai_laba")
            )
            ->groupBy('daily_sales_report_id', 'sales_code')
            ->get()
            ->groupBy('daily_sales_report_id');

        foreach ($missingIds as $id) {
            $items = $raw->get($id) ? $raw->get($id)->toArray() : [];
            \Illuminate\Support\Facades\Cache::put("ledger_breakdown_rep_{$id}", $items, now()->addDays(30));
            $cached[$id] = $items;
        }
    }

    foreach ($cached as $id => $items) {
        $dateStr = $reportDatesNew[$id] ?? null;
        if (!$dateStr) continue;
        foreach ($items as $item) {
            $origCode = strtolower(trim($item['sales_code']));
            $empCode  = isset($registeredCodes[$origCode]) ? $origCode : 'ms000';
            $key      = $dateStr . '_' . $empCode;

            if (!isset($breakdownsNew[$key])) {
                $breakdownsNew[$key] = ['ipos_laba' => 0.0, 'otomax_laba' => 0.0, 'tarik_tunai_laba' => 0.0];
            }
            $breakdownsNew[$key]['ipos_laba']       += (float) $item['ipos_laba'];
            $breakdownsNew[$key]['otomax_laba']      += (float) $item['otomax_laba'];
            $breakdownsNew[$key]['tarik_tunai_laba'] += (float) $item['tarik_tunai_laba'];
        }
    }
}

$ledgerEntriesNew = [];
foreach ($slicedMeta as $m) {
    if ($m['type'] === 'inflow') {
        $sale = $activeSales->get($m['id']);
        if (!$sale) continue;

        $empCode  = strtolower(trim($sale->employee->employee_code ?? ''));
        $key      = $sale->date->toDateString() . '_' . $empCode;
        $bd       = $breakdownsNew[$key] ?? null;

        $iposVal       = $bd ? (float) $bd['ipos_laba']        : 0.0;
        $otomaxVal     = $bd ? (float) $bd['otomax_laba']      : 0.0;
        $tarikTunaiVal = $bd ? (float) $bd['tarik_tunai_laba'] : 0.0;
        $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

        $ledgerEntriesNew[] = [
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
}

$t3 = microtime(true);
$durationNew = $t3 - $t2;
echo "2. Versi Baru (Lightweight): " . number_format($durationNew, 4) . " detik (Memory Peak: " . number_format(memory_get_peak_usage() / 1024 / 1024, 2) . " MB)\n";

$improvement = ($durationOld - $durationNew) / $durationOld * 100;
echo "Peningkatan Kecepatan    : " . number_format($improvement, 2) . "%\n\n";

// Bandingkan isi 50 entries
$match = json_encode($slicedOld) === json_encode($ledgerEntriesNew);
echo "Apakah Data 50 Baris Identik?: " . ($match ? "YA! (SUKSES)" : "TIDAK! (GAGAL)") . "\n";
