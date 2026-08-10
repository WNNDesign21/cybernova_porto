<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    Livewire\Livewire::test(App\Livewire\Owner\KpiMatrix::class);
    echo "OK\n";
} catch (\Throwable $e) {
    echo $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
}
