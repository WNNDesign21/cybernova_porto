<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Livewire\Livewire;

echo "=== MEMULAI TEST UNTUK NORMALISASI OUTLET CODE ===\n";

try {
    $test = Livewire::test('owner.daily-report-upload');
    $instance = $test->instance();
    
    $cases = [
        'MSB02' => 'tkcab02',
        'MSB20' => 'tkcab20',
        'MSB2' => 'tkcab02',
        'msb05' => 'tkcab05',
        'TKCAB20' => 'tkcab20',
        'tkcab5' => 'tkcab05',
        'office' => 'office',
        'backup' => 'backup',
        'OUT001' => 'tkout001',
    ];
    
    $success = true;
    foreach ($cases as $input => $expected) {
        $actual = $instance->normalizeOutletCode($input);
        if ($actual === $expected) {
            echo "SUCCESS: Input '{$input}' -> Expected '{$expected}', Got '{$actual}'\n";
        } else {
            echo "FAILED: Input '{$input}' -> Expected '{$expected}', Got '{$actual}'\n";
            $success = false;
        }
    }
    
    if ($success) {
        echo "\n=== ALL TESTS PASSED! ===\n";
    } else {
        echo "\n=== SOME TESTS FAILED! ===\n";
    }
} catch (\Exception $e) {
    echo "TEST ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
