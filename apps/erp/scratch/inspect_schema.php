<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$columns = Schema::getColumnListing('attendances');
echo "Columns in attendances:\n";
print_r($columns);

$conn = Schema::getConnection();
$tableInfo = $conn->select("DESCRIBE attendances");
foreach ($tableInfo as $col) {
    echo "Field: {$col->Field} | Type: {$col->Type} | Null: {$col->Null} | Default: {$col->Default}\n";
}
