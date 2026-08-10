<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$service = app(\App\Services\FinancialLedgerService::class);

$startDate = \Carbon\Carbon::create(2026, 1, 1)->startOfMonth();
$endDate = \Carbon\Carbon::create(2026, 1, 1)->endOfMonth();

$res = $service->getLedgerData(
    'monthly', 2026, $startDate, $endDate,
    1, 2026,
    null, null, null,
    '', 'all', 1, 50
);

echo "Beginning Balance from service: " . number_format($res['beginningBalance'], 2) . "\n";
echo "Current Balance from service: " . number_format($res['currentBalance'], 2) . "\n";
