<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Carbon\Carbon;

$clockInDateTime = Carbon::parse('2026-06-22 09:03:00');
$scheduledDateTime = Carbon::parse('2026-06-22 09:00:00');

echo "clockInDateTime: " . $clockInDateTime->toDateTimeString() . " (" . $clockInDateTime->timezoneName . ")\n";
echo "scheduledDateTime: " . $scheduledDateTime->toDateTimeString() . " (" . $scheduledDateTime->timezoneName . ")\n";

$gt = $clockInDateTime->gt($scheduledDateTime) ? 'true' : 'false';
echo "clockInDateTime->gt(scheduledDateTime): " . $gt . "\n";

$diff = $clockInDateTime->diffInMinutes($scheduledDateTime);
echo "diffInMinutes: " . $diff . "\n";

$diffAbsoluteFalse = $clockInDateTime->diffInMinutes($scheduledDateTime, false);
echo "diffInMinutes(scheduledDateTime, false): " . $diffAbsoluteFalse . "\n";
