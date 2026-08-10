<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

Schema::table('kpi_product_targets', function (Blueprint $table) {
    if (!Schema::hasColumn('kpi_product_targets', 'outlets_json')) {
        $table->json('outlets_json')->nullable();
    }
    if (!Schema::hasColumn('kpi_product_targets', 'positions_json')) {
        $table->json('positions_json')->nullable();
    }
    if (!Schema::hasColumn('kpi_product_targets', 'employees_json')) {
        $table->json('employees_json')->nullable();
    }
});

echo "Schema updated successfully!\n";
