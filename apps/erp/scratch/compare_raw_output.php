<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$startDate = '2026-02-01';
$endDate = '2026-02-28';

$reports = DB::table('daily_sales_reports')
    ->whereBetween('date', [$startDate, $endDate])
    ->select('id', 'date')
    ->get();
$reportIds = $reports->pluck('id')->toArray();
$reportDates = $reports->pluck('date', 'id')->map(function($d) {
    return \Carbon\Carbon::parse($d)->toDateString();
})->toArray();

// 1. QUERY LAMA (JOIN)
$oldItems = DB::table('daily_sales_items')
    ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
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

// 2. QUERY BARU (MURNI NO JOIN, DI-MAP PHP)
$newItemsRaw = DB::table('daily_sales_items')
    ->whereIn('daily_sales_report_id', $reportIds)
    ->select(
        'daily_sales_report_id',
        'sales_code',
        DB::raw("SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba"),
        DB::raw("SUM(CASE WHEN type = 'TRXX' THEN laba ELSE 0.0 END) as otomax_laba"),
        DB::raw("SUM(CASE WHEN type = 'TARIK_TUNAI' THEN laba ELSE 0.0 END) as tarik_tunai_laba")
    )
    ->groupBy('daily_sales_report_id', 'sales_code')
    ->get();

$newItemsMapped = [];
foreach ($newItemsRaw as $item) {
    $dateStr = $reportDates[$item->daily_sales_report_id] ?? null;
    if (!$dateStr) continue;
    $key = $dateStr . '_' . strtolower(trim($item->sales_code));
    if (!isset($newItemsMapped[$key])) {
        $newItemsMapped[$key] = ['ipos' => 0.0, 'otomax' => 0.0, 'tt' => 0.0];
    }
    $newItemsMapped[$key]['ipos'] += (float)$item->ipos_laba;
    $newItemsMapped[$key]['otomax'] += (float)$item->otomax_laba;
    $newItemsMapped[$key]['tt'] += (float)$item->tarik_tunai_laba;
}

$oldItemsMapped = [];
foreach ($oldItems as $item) {
    $dateStr = \Carbon\Carbon::parse($item->date)->toDateString();
    $key = $dateStr . '_' . strtolower(trim($item->sales_code));
    if (!isset($oldItemsMapped[$key])) {
        $oldItemsMapped[$key] = ['ipos' => 0.0, 'otomax' => 0.0, 'tt' => 0.0];
    }
    $oldItemsMapped[$key]['ipos'] += (float)$item->ipos_laba;
    $oldItemsMapped[$key]['otomax'] += (float)$item->otomax_laba;
    $oldItemsMapped[$key]['tt'] += (float)$item->tarik_tunai_laba;
}

ksort($oldItemsMapped);
ksort($newItemsMapped);

echo "Total Keys Old: " . count($oldItemsMapped) . "\n";
echo "Total Keys New: " . count($newItemsMapped) . "\n\n";

$diffCount = 0;
foreach ($oldItemsMapped as $key => $oldVal) {
    if (!isset($newItemsMapped[$key])) {
        echo "Missing Key in New: {$key}\n";
        $diffCount++;
        if ($diffCount > 5) break;
        continue;
    }
    $newVal = $newItemsMapped[$key];
    $diffs = [];
    foreach ($oldVal as $k => $v) {
        if (abs($newVal[$k] - $v) > 0.01) {
            $diffs[] = "$k: (Old) $v != (New) {$newVal[$k]}";
        }
    }
    if (!empty($diffs)) {
        echo "Difference on {$key}:\n  " . implode("\n  ", $diffs) . "\n";
        $diffCount++;
        if ($diffCount > 5) break;
    }
}

if ($diffCount === 0 && count($oldItemsMapped) === count($newItemsMapped)) {
    echo "QUERY DATA MATS: 100% MATCH!\n";
} else {
    echo "QUERY DATA MATS: MISMATCH DETECTED!\n";
}
