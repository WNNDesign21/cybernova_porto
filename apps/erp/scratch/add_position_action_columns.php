<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

Schema::table('positions', function (Blueprint $table) {
    if (!Schema::hasColumn('positions', 'can_manage_access')) {
        $table->boolean('can_manage_access')->default(false)->after('kpi_view_scope');
    }
    if (!Schema::hasColumn('positions', 'can_manage_product_targets')) {
        $table->boolean('can_manage_product_targets')->default(false)->after('can_manage_access');
    }
    if (!Schema::hasColumn('positions', 'can_manage_brand_targets')) {
        $table->boolean('can_manage_brand_targets')->default(false)->after('can_manage_product_targets');
    }
});

echo "Position action permission columns added successfully\n";
