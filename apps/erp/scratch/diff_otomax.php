<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\SalesSummary;
use App\Models\DailySalesItem;
use Illuminate\Support\Facades\DB;

$startDate = '2026-01-01';
$endDate = '2026-01-31';

// Dashboard method
$dbOtomax = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
    ->whereBetween('daily_sales_reports.date', [$startDate, $endDate])
    ->where('daily_sales_items.type', 'TRXX')
    ->sum('daily_sales_items.laba');

echo "Dashboard Laba Otomax: " . number_format($dbOtomax, 2) . "\n";

// Ledger method
$rawSales = SalesSummary::whereBetween('date', [$startDate, $endDate])->with(['employee'])->get();

$breakdowns = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
    ->whereBetween('daily_sales_reports.date', [$startDate, $endDate])
    ->select(
        'daily_sales_reports.date',
        'daily_sales_items.sales_code',
        DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba")
    )
    ->groupBy('daily_sales_reports.date', 'daily_sales_items.sales_code')
    ->get()
    ->groupBy(function($item) {
        $dateStr = $item->date instanceof \Carbon\Carbon ? $item->date->toDateString() : \Carbon\Carbon::parse($item->date)->toDateString();
        return $dateStr . '_' . strtolower(trim($item->sales_code));
    });

$totalLedgerOtomax = 0;
$missingSummaries = [];

// Let's also check which DailySalesItem breakdowns are NOT matched in the Ledger loop
$unmatchedOtomax = [];
$breakdownMap = [];

foreach ($breakdowns as $key => $items) {
    $item = $items->first();
    $laba = (float)$item->otomax_laba;
    if ($laba > 0) {
        $breakdownMap[$key] = $laba;
    }
}

$matchedMap = [];
foreach ($rawSales as $sale) {
    $empCode = strtolower(trim($sale->employee->employee_code ?? ''));
    $lookupKey = $sale->date->toDateString() . '_' . $empCode;
    
    if (isset($breakdownMap[$lookupKey])) {
        $totalLedgerOtomax += $breakdownMap[$lookupKey];
        $matchedMap[$lookupKey] = true;
    }
}

echo "Ledger Laba Otomax: " . number_format($totalLedgerOtomax, 2) . "\n";
echo "Difference: " . number_format($dbOtomax - $totalLedgerOtomax, 2) . "\n";

echo "\n--- UNMATCHED BREAKDOWNS (DailySalesItem has it, but no SalesSummary exists) ---\n";
$unmatchedSum = 0;
foreach ($breakdownMap as $key => $laba) {
    if (!isset($matchedMap[$key])) {
        echo "Key: {$key} | Laba: " . number_format($laba, 2) . "\n";
        $unmatchedSum += $laba;
    }
}
echo "Total Unmatched Laba: " . number_format($unmatchedSum, 2) . "\n";
