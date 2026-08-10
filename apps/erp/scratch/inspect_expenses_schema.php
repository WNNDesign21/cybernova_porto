<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$columns = Schema::getColumnListing('expenses');
echo "Columns in expenses:\n";
print_r($columns);

$conn = Schema::getConnection();
$tableInfo = $conn->select("DESCRIBE expenses");
foreach ($tableInfo as $col) {
    echo "Field: {$col->Field} | Type: {$col->Type} | Null: {$col->Null} | Default: {$col->Default}\n";
}
