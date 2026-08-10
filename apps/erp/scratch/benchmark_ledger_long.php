<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DailySalesItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

$startDate = Carbon::parse('2026-02-01');
$endDate = Carbon::parse('2026-07-31');

echo "=== BENCHMARK BREAKDOWN QUERY (6 BULAN: Feb - Jul 2026) ===\n\n";

$reports = \DB::table('daily_sales_reports')
    ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
    ->select('id', 'date')
    ->get();
$reportIds = $reports->pluck('id')->toArray();
$reportDates = $reports->pluck('date', 'id')->map(function($d) {
    return $d instanceof Carbon ? $d->toDateString() : Carbon::parse($d)->toDateString();
})->toArray();

echo "Total Report IDs: " . count($reportIds) . "\n\n";

// --- VERSI LAMA (DENGAN JOIN) ---
$t0 = microtime(true);
$rawBreakdownsOld = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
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
$t1 = microtime(true);
$durationOld = $t1 - $t0;
echo "1. Versi Dengan Join (Lama): " . number_format($durationOld, 4) . " detik (Count: " . $rawBreakdownsOld->count() . ")\n";

// --- VERSI BARU (TANPA JOIN / MURNI AGGREGATED DI DAILY_SALES_ITEMS) ---
$t2 = microtime(true);
$rawBreakdownsNew = DailySalesItem::whereIn('daily_sales_report_id', $reportIds)
    ->select(
        'daily_sales_report_id',
        'sales_code',
        DB::raw("SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba"),
        DB::raw("SUM(CASE WHEN type = 'TRXX' THEN laba ELSE 0.0 END) as otomax_laba"),
        DB::raw("SUM(CASE WHEN type = 'TARIK_TUNAI' THEN laba ELSE 0.0 END) as tarik_tunai_laba")
    )
    ->groupBy('daily_sales_report_id', 'sales_code')
    ->get();
$t3 = microtime(true);
$durationNew = $t3 - $t2;
echo "2. Versi Tanpa Join (Baru): " . number_format($durationNew, 4) . " detik (Count: " . $rawBreakdownsNew->count() . ")\n";

$improvement = ($durationOld - $durationNew) / $durationOld * 100;
echo "Peningkatan Kecepatan   : " . number_format($improvement, 2) . "%\n\n";

// Bandingkan isi data
$oldMapped = [];
foreach ($rawBreakdownsOld as $item) {
    $dateStr = $item->date instanceof Carbon ? $item->date->toDateString() : Carbon::parse($item->date)->toDateString();
    $key = $dateStr . '_' . strtolower(trim($item->sales_code));
    $oldMapped[$key] = [
        'ipos_laba' => (float)$item->ipos_laba,
        'otomax_laba' => (float)$item->otomax_laba,
        'tarik_tunai_laba' => (float)$item->tarik_tunai_laba,
    ];
}

$newMapped = [];
foreach ($rawBreakdownsNew as $item) {
    $dateStr = $reportDates[$item->daily_sales_report_id] ?? null;
    if (!$dateStr) continue;
    $key = $dateStr . '_' . strtolower(trim($item->sales_code));
    
    if (!isset($newMapped[$key])) {
        $newMapped[$key] = [
            'ipos_laba' => 0.0,
            'otomax_laba' => 0.0,
            'tarik_tunai_laba' => 0.0,
        ];
    }
    $newMapped[$key]['ipos_laba'] += (float)$item->ipos_laba;
    $newMapped[$key]['otomax_laba'] += (float)$item->otomax_laba;
    $newMapped[$key]['tarik_tunai_laba'] += (float)$item->tarik_tunai_laba;
}

ksort($oldMapped);
ksort($newMapped);

$match = json_encode($oldMapped) === json_encode($newMapped);
echo "Apakah Data 100% Identik?: " . ($match ? "YA! (SUKSES)" : "TIDAK! (GAGAL)") . "\n";
