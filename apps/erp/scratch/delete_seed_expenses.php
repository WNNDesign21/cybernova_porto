<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Expense;

$dummyIds = [1, 2, 3, 5, 6, 7, 8];
$deleted = Expense::whereIn('id', $dummyIds)->delete();
echo "Successfully deleted $deleted dummy expenses.\n";
