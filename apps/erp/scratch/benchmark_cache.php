<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DailySalesItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

$startDate = Carbon::parse('2026-02-01');
$endDate = Carbon::parse('2026-07-31');

$reports = \DB::table('daily_sales_reports')
    ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
    ->select('id', 'date')
    ->get();
$reportIds = $reports->pluck('id')->toArray();
$reportDates = $reports->pluck('date', 'id')->map(function($d) {
    return $d instanceof Carbon ? $d->toDateString() : Carbon::parse($d)->toDateString();
})->toArray();

echo "=== BENCHMARK CACHING BREAKDOWN (6 BULAN: Feb - Jul 2026) ===\n";
echo "Total Report IDs: " . count($reportIds) . "\n\n";

// Bersihkan cache lama untuk testing benchmark agar adil
foreach ($reportIds as $id) {
    Cache::forget("ledger_breakdown_rep_{$id}");
}

// 1. Eksekusi Pertama (Cache Miss - Mengisi Cache)
$t0 = microtime(true);

$missingReportIds = [];
$breakdowns = [];

// Cek mana saja yang tidak ada di cache
foreach ($reportIds as $id) {
    $cached = Cache::get("ledger_breakdown_rep_{$id}");
    if ($cached !== null) {
        $breakdowns[$id] = $cached;
    } else {
        $missingReportIds[] = $id;
    }
}

// Query hanya untuk report IDs yang belum ada di cache
if (!empty($missingReportIds)) {
    $rawBreakdowns = DailySalesItem::whereIn('daily_sales_report_id', $missingReportIds)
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

    foreach ($missingReportIds as $id) {
        $items = $rawBreakdowns->get($id) ? $rawBreakdowns->get($id)->toArray() : [];
        // Simpan ke cache selamanya
        Cache::put("ledger_breakdown_rep_{$id}", $items, now()->addDays(30));
        $breakdowns[$id] = $items;
    }
}

$t1 = microtime(true);
$durationMiss = $t1 - $t0;
echo "1. Pertama Kali Run (Cache Miss/Fill): " . number_format($durationMiss, 4) . " detik\n";

// 2. Eksekusi Kedua (Cache Hit - Mengambil dari Cache)
$t2 = microtime(true);

$breakdownsHit = [];
$missingReportIdsHit = [];

foreach ($reportIds as $id) {
    $cached = Cache::get("ledger_breakdown_rep_{$id}");
    if ($cached !== null) {
        $breakdownsHit[$id] = $cached;
    } else {
        $missingReportIdsHit[] = $id;
    }
}

// (Query missing jika ada)
if (!empty($missingReportIdsHit)) {
    // Harusnya kosong
}

$t3 = microtime(true);
$durationHit = $t3 - $t2;
echo "2. Kedua Kali Run (Cache Hit/Instan): " . number_format($durationHit, 4) . " detik\n";

$improvement = ($durationMiss - $durationHit) / $durationMiss * 100;
echo "Peningkatan Kecepatan (Cache)       : " . number_format($improvement, 2) . "%\n";
