<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== DUMP DATA TABLE outlet_product_targets ===\n\n";
$targets = App\Models\OutletProductTarget::all();
foreach ($targets as $t) {
    echo "ID: {$t->id} | Name: {$t->target_name} | Month: " . ($t->target_month ? $t->target_month->toDateString() : 'NULL') . " | Source: {$t->data_source} | Outlets: " . json_encode($t->outlets_json) . " | Positions: " . json_encode($t->positions_json) . "\n";
}
