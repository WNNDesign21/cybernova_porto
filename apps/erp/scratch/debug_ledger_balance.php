<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$cutoffDate = '2026-01-01';

$totalHistInflow = \App\Models\SalesSummary::where('date', '<', $cutoffDate)->sum('total_laba');
$totalHistExpenses = \App\Models\Expense::where('status', 'approved')->where('date', '<', $cutoffDate)->sum('amount');

// Payroll
$totalHistPayroll = \App\Models\Payroll::where(function ($q) {
    $q->where('year', '<', 2026)
      ->orWhere(function ($sub) {
          $sub->where('year', 2026)->where('month', '<', 1);
      });
})->sum('net_pay');

echo "CUTOFF DATE: $cutoffDate\n";
echo "Total Historical Inflow (Laba): " . number_format($totalHistInflow, 2) . "\n";
echo "Total Historical Expenses: " . number_format($totalHistExpenses, 2) . "\n";
echo "Total Historical Payroll: " . number_format($totalHistPayroll, 2) . "\n";
echo "Resulting Beginning Balance: " . number_format($totalHistInflow - $totalHistExpenses - $totalHistPayroll, 2) . "\n";

// Let's find if there are any specific records:
if ($totalHistInflow > 0) {
    echo "\nInflow records before 2026-01-01:\n";
    print_r(\App\Models\SalesSummary::where('date', '<', $cutoffDate)->get(['date', 'total_laba'])->toArray());
}

if ($totalHistExpenses > 0) {
    echo "\nExpense records before 2026-01-01:\n";
    print_r(\App\Models\Expense::where('status', 'approved')->where('date', '<', $cutoffDate)->get(['date', 'amount', 'category_code', 'notes'])->toArray());
}

if ($totalHistPayroll > 0) {
    echo "\nPayroll records before 2026-01-01:\n";
    print_r(\App\Models\Payroll::where(function ($q) {
        $q->where('year', '<', 2026);
    })->get(['year', 'month', 'net_pay'])->toArray());
}
