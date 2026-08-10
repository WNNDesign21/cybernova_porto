<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

if (!Schema::hasColumn('positions', 'kpi_view_scope')) {
    Schema::table('positions', function (Blueprint $table) {
        $table->string('kpi_view_scope')->default('all')->after('kpi_config_json');
    });
    echo "Column kpi_view_scope added successfully\n";
} else {
    echo "Column already exists\n";
}
