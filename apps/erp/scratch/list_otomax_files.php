<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$files = glob('Kelengkapan Data/OtomaX/*.xlsx');
foreach ($files as $f) {
    echo 'File: ' . $f . ' | Size: ' . filesize($f) . ' bytes' . PHP_EOL;
}

$janFiles = glob('Kelengkapan Data/OtomaX/JANUARI/*.xlsx');
foreach ($janFiles as $f) {
    echo 'Sub-Jan File: ' . $f . ' | Size: ' . filesize($f) . ' bytes' . PHP_EOL;
}
