<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== MEMERIKSA INDEX DATABASE MITRA SUBUR (MYSQL) ===\n";

$tables = ['daily_sales_reports', 'daily_sales_items', 'sales_summaries', 'expenses', 'payrolls'];

foreach ($tables as $table) {
    echo "\nTable: {$table}\n";
    try {
        $indexes = DB::select("SHOW INDEX FROM {$table}");
        
        if (empty($indexes)) {
            echo "  No indexes found!\n";
        } else {
            foreach ($indexes as $idx) {
                echo "  Index: {$idx->Key_name} | Column: {$idx->Column_name}\n";
            }
        }
    } catch (\Exception $e) {
        echo "  Error: " . $e->getMessage() . "\n";
    }
}
