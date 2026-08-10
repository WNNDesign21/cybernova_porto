<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\SalesVisit;

// Cari data KJS-2026-0025 di database local jika disinkronkan, atau tampilkan format link foto
$visit = SalesVisit::where('visit_no', 'KJS-2026-0025')->first();
if ($visit) {
    echo "KJS-2026-0025 RAW: " . $visit->getRawOriginal('visit_photo_img') . "\n";
    echo "KJS-2026-0025 ACCESSOR: " . json_encode($visit->visit_photo_img) . "\n";
} else {
    echo "KJS-2026-0025 not found in local DB.\n";
}
