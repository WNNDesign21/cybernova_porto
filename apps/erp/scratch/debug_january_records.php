<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$year = 2026;
$month = 1;
$startDate = \Carbon\Carbon::create($year, $month, 1)->startOfMonth();
$endDate = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();

// Query all SalesSummary in Jan 2026
$salesSum = \App\Models\SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])->sum('total_laba');
$expensesSum = \App\Models\Expense::where('status', 'approved')->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])->sum('amount');
$payrollSum = \App\Models\Payroll::where('year', $year)->where('month', $month)->sum('net_pay');

echo "JANUARY 2026 TOTALS:\n";
echo "Sales total_laba: " . number_format($salesSum, 2) . "\n";
echo "Expenses: " . number_format($expensesSum, 2) . "\n";
echo "Payroll: " . number_format($payrollSum, 2) . "\n";

// Let's run the query for sales summaries with date < '2026-01-01' again, but checking for nulls or soft deletes:
// Note: SalesSummary doesn't have soft deletes, but let's check
echo "\nChecking all SalesSummary where date < 2026-01-01:\n";
$allSalesBefore = \App\Models\SalesSummary::where('date', '<', '2026-01-01')->get();
foreach ($allSalesBefore as $s) {
    echo "- Date: {$s->date->toDateString()}, Laba: {$s->total_laba}, Outlet: {$s->outlet_id}, Employee: {$s->employee_id}\n";
}

echo "\nChecking all Expenses where date < 2026-01-01:\n";
$allExpensesBefore = \App\Models\Expense::where('date', '<', '2026-01-01')->get();
foreach ($allExpensesBefore as $e) {
    echo "- Date: {$e->date}, Amount: {$e->amount}, Status: {$e->status}\n";
}

echo "\nChecking all Payroll where created_at < 2026-01-01 or year < 2026:\n";
$allPayrollBefore = \App\Models\Payroll::where('year', '<', 2026)->get();
foreach ($allPayrollBefore as $p) {
    echo "- Year: {$p->year}, Month: {$p->month}, Net Pay: {$p->net_pay}\n";
}
