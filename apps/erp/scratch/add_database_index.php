<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== MENAMBAHKAN INDEX PADA KOLOM DATE DI DAILY_SALES_REPORTS ===\n";

try {
    // Cek apakah index sudah ada
    $indexes = DB::select("SHOW INDEX FROM daily_sales_reports WHERE Key_name = 'daily_sales_reports_date_index'");
    
    if (empty($indexes)) {
        DB::statement("ALTER TABLE daily_sales_reports ADD INDEX daily_sales_reports_date_index (date)");
        echo "Index 'daily_sales_reports_date_index' berhasil ditambahkan! ✅\n";
    } else {
        echo "Index 'daily_sales_reports_date_index' sudah ada sebelumnya. \n";
    }
} catch (\Exception $e) {
    echo "Gagal menambahkan index: " . $e->getMessage() . "\n";
}
