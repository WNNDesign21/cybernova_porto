<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\SalesVisit;

$v = SalesVisit::where('visit_no', 'KJS-2026-0025')->first();
if ($v) {
    echo "RAW DATABASE VALUE:\n";
    var_dump($v->getRawOriginal('visit_photo_img'));
    echo "\nACCESSOR VALUE:\n";
    var_dump($v->visit_photo_img);
} else {
    // Ambil record terakhir jika KJS-2026-0025 tidak ada di local
    $v2 = SalesVisit::orderBy('id', 'desc')->first();
    if ($v2) {
        echo "LATEST VISIT RAW:\n";
        var_dump($v2->getRawOriginal('visit_photo_img'));
        echo "\nLATEST ACCESSOR:\n";
        var_dump($v2->visit_photo_img);
    } else {
        echo "No SalesVisit records found.\n";
    }
}
