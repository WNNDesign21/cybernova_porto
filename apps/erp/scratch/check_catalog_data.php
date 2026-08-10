<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$total = DB::table('product_catalogs')->count();
echo "Total semua data: $total\n\n";

$bySource = DB::table('product_catalogs')
    ->selectRaw('source_type, COUNT(*) as cnt')
    ->groupBy('source_type')
    ->get();

echo "Data per source_type:\n";
foreach ($bySource as $row) {
    $st = $row->source_type ?? 'NULL';
    echo "  source_type='$st' : {$row->cnt} records\n";
}

echo "\nSample 5 data pertama:\n";
$samples = DB::table('product_catalogs')->limit(5)->get();
foreach ($samples as $r) {
    echo "  [{$r->item_code}] {$r->item_name} | cat={$r->category} | source=" . ($r->source_type ?? 'NULL') . "\n";
}
