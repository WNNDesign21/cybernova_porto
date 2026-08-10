<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DailySalesItem;

$items = DailySalesItem::where('type', 'TRXX')
    ->select('item_name')
    ->selectRaw('count(*) as cnt, sum(laba) as total_laba')
    ->groupBy('item_name')
    ->get();

$tarikTunaiCodes = [];
$otomaxCodes = [];

foreach ($items as $item) {
    $name = strtoupper($item->item_name);
    // Let's see if we can identify Tarik Tunai vs Otomax.
    // Usually bank transactions start with bank codes like BRI, BCA, BNI, PNI, MDR, SEABANK, Mandiri, etc.
    // Or if it starts with BDANA (Bank DANA) or BGOPAY (Bank Gopay)?
    // Let's inspect the distinct item names that look like banks.
    if (preg_match('/^(BRI|BCA|PNI|BNI|MDR|SEABANK|BSI|MANDIRI|BDANA|BGOPAY|BANK|TRANSFER|TARIK|TUNAI)/i', $name)) {
        $tarikTunaiCodes[] = [
            'name' => $item->item_name,
            'cnt' => $item->cnt,
            'laba' => $item->total_laba
        ];
    } else {
        $otomaxCodes[] = [
            'name' => $item->item_name,
            'cnt' => $item->cnt,
            'laba' => $item->total_laba
        ];
    }
}

echo "--- TARIK TUNAI CODES CANDIDATES ---\n";
$tt_laba = 0;
foreach ($tarikTunaiCodes as $c) {
    echo "Item: {$c['name']} | Count: {$c['cnt']} | Laba: {$c['laba']}\n";
    $tt_laba += $c['laba'];
}
echo "Total Laba Tarik Tunai: " . $tt_laba . "\n";

echo "\n--- OTOMAX CODES CANDIDATES (TOP 30) ---\n";
usort($otomaxCodes, fn($a, $b) => $b['laba'] <=> $a['laba']);
$oto_laba = 0;
foreach ($otomaxCodes as $idx => $c) {
    if ($idx < 30) {
        echo "Item: {$c['name']} | Count: {$c['cnt']} | Laba: {$c['laba']}\n";
    }
    $oto_laba += $c['laba'];
}
echo "Total Laba Otomax: " . $oto_laba . "\n";
echo "Total TRXX Laba: " . ($tt_laba + $oto_laba) . "\n";
