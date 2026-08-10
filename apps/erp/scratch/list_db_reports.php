<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$reports = \App\Models\DailySalesReport::whereMonth('date', 1)->whereYear('date', 2026)->get();
foreach ($reports as $r) {
    echo 'Report ID: ' . $r->id . ' | Date: ' . $r->date . ' | Filename: ' . $r->filename . PHP_EOL;
}
