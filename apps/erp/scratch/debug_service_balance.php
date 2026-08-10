<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$year = 2026;
$fromMonth = 1;
$toMonth = 1;

// Mock the parameters passed to getLedgerData
$startDate = \Carbon\Carbon::create($year, $fromMonth, 1)->startOfMonth();
$endDate = \Carbon\Carbon::create($year, $toMonth, 1)->endOfMonth();

// Re-run the exact queries from FinancialLedgerService

$histInflow = \App\Models\SalesSummary::where('date', '<', $startDate->toDateString());
$totalHistInflow = (float) $histInflow->sum('total_laba');

$histExpenses = \App\Models\Expense::where('status', 'approved')->where('date', '<', $startDate->toDateString());
$totalHistExpenses = (float) $histExpenses->sum('amount');

$histPayroll = \App\Models\Payroll::query();
$histPayroll->where(function ($q) use ($year, $fromMonth) {
    $q->where('year', '<', $year)
      ->orWhere(function ($sub) use ($year, $fromMonth) {
          $sub->where('year', $year)->where('month', '<', $fromMonth);
      });
});
$totalHistPayroll = (float) $histPayroll->sum('net_pay');

$beginningBalance = $totalHistInflow - $totalHistExpenses - $totalHistPayroll;

echo "LEDGER CALCULATION FOR JAN 2026:\n";
echo "Total Historical Inflow: " . number_format($totalHistInflow, 2) . "\n";
echo "Total Historical Expenses: " . number_format($totalHistExpenses, 2) . "\n";
echo "Total Historical Payroll: " . number_format($totalHistPayroll, 2) . "\n";
echo "Beginning Balance: " . number_format($beginningBalance, 2) . "\n";

// Let's dump all sales summaries before 2026-01-01
echo "\nAll Sales Summaries before 2026-01-01:\n";
print_r(\App\Models\SalesSummary::where('date', '<', $startDate->toDateString())->get(['date', 'total_laba', 'outlet_id'])->toArray());

// Let's check if there are any other sales summaries in the database
echo "\nTotal Sales Summaries in DB: " . \App\Models\SalesSummary::count() . "\n";
echo "Min Date in Sales Summaries: " . \App\Models\SalesSummary::min('date') . "\n";
echo "Max Date in Sales Summaries: " . \App\Models\SalesSummary::max('date') . "\n";
