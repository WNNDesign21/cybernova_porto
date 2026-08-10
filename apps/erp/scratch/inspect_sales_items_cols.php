<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$cols = \Schema::getColumnListing('daily_sales_items');
echo implode(', ', $cols) . PHP_EOL;
