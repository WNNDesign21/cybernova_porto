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

$rawSales = SalesSummary::whereBetween('date', [$startDate, $endDate])->with(['employee'])->get();

$breakdowns = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
    ->whereBetween('daily_sales_reports.date', [$startDate, $endDate])
    ->select(
        'daily_sales_reports.date',
        'daily_sales_items.sales_code',
        DB::raw("SUM(CASE WHEN daily_sales_items.type != 'TRXX' AND daily_sales_items.type != 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba"),
        DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba"),
        DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba")
    )
    ->groupBy('daily_sales_reports.date', 'daily_sales_items.sales_code')
    ->get()
    ->groupBy(function($item) {
        $dateStr = $item->date instanceof \Carbon\Carbon ? $item->date->toDateString() : \Carbon\Carbon::parse($item->date)->toDateString();
        return $dateStr . '_' . strtolower($item->sales_code); // No trim
    });

$totalOtomax = 0;
$totalIpos = 0;
$totalTarikTunai = 0;
$totalLain = 0;

$matchedCount = 0;
$unmatchedCount = 0;

foreach ($rawSales as $sale) {
    $empCode = strtolower($sale->employee->employee_code ?? ''); // No trim
    $lookupKey = $sale->date->toDateString() . '_' . $empCode;
    $itemBreakdown = $breakdowns->get($lookupKey)?->first();

    if ($itemBreakdown) {
        $matchedCount++;
        $iposVal = (float)$itemBreakdown->ipos_laba;
        $otomaxVal = (float)$itemBreakdown->otomax_laba;
        $tarikTunaiVal = (float)$itemBreakdown->tarik_tunai_laba;
        $lainVal = 0.0;
    } else {
        $unmatchedCount++;
        $iposVal = 0.0;
        $otomaxVal = 0.0;
        $tarikTunaiVal = 0.0;
        $lainVal = (float)$sale->total_laba;
    }

    if ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) {
        $lainVal = (float)$sale->total_laba;
    }

    $totalOtomax += $otomaxVal;
    $totalIpos += $iposVal;
    $totalTarikTunai += $tarikTunaiVal;
    $totalLain += $lainVal;
}

echo "Simulated Ledger Totals Jan 2026 (WITHOUT TRIM):" . PHP_EOL;
echo "Matched Count: " . $matchedCount . PHP_EOL;
echo "Unmatched Count: " . $unmatchedCount . PHP_EOL;
echo "Total Otomax (Laba): " . $totalOtomax . PHP_EOL;
echo "Total IPOS (Laba): " . $totalIpos . PHP_EOL;
echo "Total Tarik Tunai (Laba): " . $totalTarikTunai . PHP_EOL;
echo "Total Lain (Laba): " . $totalLain . PHP_EOL;
