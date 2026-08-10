<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$count = \App\Models\Attendance::where('status', 'forgot')
    ->where('request_type', 'out')
    ->whereTime('clock_in', '00:00:00')
    ->update(['clock_in' => null]);

echo "Updated {$count} invalid 00:00 clock_in records to NULL\n";
