<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$year = 2026;
$month = 1;
$startDate = \Carbon\Carbon::create($year, $month, 1)->startOfMonth();
$endDate = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();

$service = app(\App\Services\FinancialLedgerService::class);
$res = $service->getLedgerData(
    'monthly', $year, $startDate, $endDate,
    $month, $year,
    null, null, null,
    '', 'all', 1, 1000
);

echo "Beginning Balance: " . number_format($res['beginningBalance'], 2) . "\n";
echo "Total Entries: " . count($res['entries']) . "\n";

echo "\nFirst 20 chronologically sorted entries:\n";
$entries = $res['entries'];
// Sort ascending by date
usort($entries, fn ($a, $b) => strcmp($a['date'], $b['date']));

for ($i = 0; $i < min(20, count($entries)); $i++) {
    $e = $entries[$i];
    echo "#" . ($i+1) . " Date: {$e['date']}, Type: {$e['type']}, Ref: {$e['reference']}, Amount: " . number_format($e['amount'], 2) . ", Running Balance: " . number_format($e['balance'], 2) . "\n";
}
