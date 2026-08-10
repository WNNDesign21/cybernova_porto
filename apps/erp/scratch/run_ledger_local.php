<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\SalesSummary;
use App\Models\DailySalesItem;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

$startDate = Carbon::create(2026, 1, 1)->startOfMonth();
$endDate = Carbon::create(2026, 1, 1)->endOfMonth();

$qRawSales = SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])->with(['outlet', 'employee']);
$rawSales = $qRawSales->get();

$breakdowns = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
    ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()])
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
        return $dateStr . '_' . strtolower(trim($item->sales_code));
    });

$totalLedgerOtomax = 0;
$totalLedgerTarikTunai = 0;
$totalLedgerIpos = 0;
$totalLedgerLain = 0;

$ledgerEntries = [];
foreach ($rawSales as $sale) {
    $empCode = strtolower(trim($sale->employee->employee_code ?? ''));
    $lookupKey = $sale->date->toDateString() . '_' . $empCode;
    $itemBreakdown = $breakdowns->get($lookupKey)?->first();

    $iposVal = $itemBreakdown ? (float)$itemBreakdown->ipos_laba : 0.0;
    $otomaxVal = $itemBreakdown ? (float)$itemBreakdown->otomax_laba : 0.0;
    $tarikTunaiVal = $itemBreakdown ? (float)$itemBreakdown->tarik_tunai_laba : 0.0;
    $lainVal = 0.0;

    if ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) {
        $lainVal = (float)$sale->total_laba;
    }

    $ledgerEntries[] = [
        'date' => $sale->date->toDateString(),
        'type' => 'inflow',
        'ipos_amount' => $iposVal,
        'otomax_amount' => $otomaxVal,
        'tarik_tunai_amount' => $tarikTunaiVal,
        'lain_amount' => $lainVal,
    ];
}

foreach ($ledgerEntries as $entry) {
    $totalLedgerIpos += $entry['ipos_amount'] ?? 0.0;
    $totalLedgerOtomax += $entry['otomax_amount'] ?? 0.0;
    $totalLedgerTarikTunai += $entry['tarik_tunai_amount'] ?? 0.0;
    $totalLedgerLain += $entry['lain_amount'] ?? 0.0;
}

echo "Total rawSales records: " . $rawSales->count() . "\n";
echo "Total Ledger Otomax: " . number_format($totalLedgerOtomax, 2) . "\n";
echo "Total Ledger Tarik Tunai: " . number_format($totalLedgerTarikTunai, 2) . "\n";
echo "Total Ledger IPOS: " . number_format($totalLedgerIpos, 2) . "\n";
echo "Total Ledger Lain: " . number_format($totalLedgerLain, 2) . "\n";
