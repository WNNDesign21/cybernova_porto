<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SalesSummary;
use App\Models\DailySalesItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

$startDate = Carbon::parse('2026-02-01');
$endDate = Carbon::parse('2026-02-28');

// --- VERSI LAMA ---
$rawBreakdownsOld = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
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

$breakdownsOld = [];
foreach ($rawBreakdownsOld as $item) {
    $dateStr  = $item->date instanceof Carbon ? $item->date->toDateString() : Carbon::parse($item->date)->toDateString();
    $origCode = strtolower(trim($item->sales_code));
    $empCode  = isset($registeredCodes[$origCode]) ? $origCode : 'ms000';
    $key      = $dateStr . '_' . $empCode;

    if (!isset($breakdownsOld[$key])) {
        $breakdownsOld[$key] = ['ipos_laba' => 0.0, 'otomax_laba' => 0.0, 'tarik_tunai_laba' => 0.0];
    }
    $breakdownsOld[$key]['ipos_laba']       += (float) $item->ipos_laba;
    $breakdownsOld[$key]['otomax_laba']      += (float) $item->otomax_laba;
    $breakdownsOld[$key]['tarik_tunai_laba'] += (float) $item->tarik_tunai_laba;
}

// --- VERSI BARU (DENGAN CACHE) ---
$reports = DB::table('daily_sales_reports')
    ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
    ->select('id', 'date')
    ->get();
$reportIds = $reports->pluck('id')->toArray();
$reportDates = $reports->pluck('date', 'id')->map(function($d) {
    return $d instanceof Carbon ? $d->toDateString() : Carbon::parse($d)->toDateString();
})->toArray();

$missingReportIds = [];
$cachedBreakdowns = [];

foreach ($reportIds as $id) {
    $cached = \Illuminate\Support\Facades\Cache::get("ledger_breakdown_rep_{$id}");
    if ($cached !== null) {
        $cachedBreakdowns[$id] = $cached;
    } else {
        $missingReportIds[] = $id;
    }
}

if (!empty($missingReportIds)) {
    $rawBreakdownsNew = DailySalesItem::whereIn('daily_sales_report_id', $missingReportIds)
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
        $items = $rawBreakdownsNew->get($id) ? $rawBreakdownsNew->get($id)->toArray() : [];
        \Illuminate\Support\Facades\Cache::put("ledger_breakdown_rep_{$id}", $items, now()->addDays(30));
        $cachedBreakdowns[$id] = $items;
    }
}

$breakdownsNew = [];
foreach ($cachedBreakdowns as $id => $items) {
    $dateStr = $reportDates[$id] ?? null;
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

ksort($breakdownsOld);
ksort($breakdownsNew);

echo "Total Breakdowns Old: " . count($breakdownsOld) . "\n";
echo "Total Breakdowns New: " . count($breakdownsNew) . "\n\n";

$diffCount = 0;
foreach ($breakdownsOld as $key => $oldVal) {
    if (!isset($breakdownsNew[$key])) {
        echo "Missing Key in New Breakdowns: {$key}\n";
        $diffCount++;
        if ($diffCount > 5) break;
        continue;
    }
    $newVal = $breakdownsNew[$key];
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

if ($diffCount === 0 && count($breakdownsOld) === count($breakdownsNew)) {
    echo "BREAKDOWN ARRAYS: 100% MATCH!\n";
} else {
    echo "BREAKDOWN ARRAYS: MISMATCH DETECTED!\n";
}
