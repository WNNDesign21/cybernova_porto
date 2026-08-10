<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\DB;

/**
 * Convert DMS (Degrees Minutes Seconds) string to decimal degrees.
 * Format: 6°12'50.6"S 107°16'18.5"E
 * Returns [lat, lng] as float or null if not parseable
 */
function dmsToDecimal(string $dms): ?array
{
    // Match pattern: 6°12'50.6"S 107°16'18.5"E
    $pattern = '/(\d+)°(\d+)\'([\d.]+)"([NS])\s+(\d+)°(\d+)\'([\d.]+)"([EW])/u';
    if (!preg_match($pattern, trim($dms), $m)) {
        return null;
    }

    $lat = $m[1] + $m[2] / 60 + $m[3] / 3600;
    if ($m[4] === 'S') $lat = -$lat;

    $lng = $m[5] + $m[6] / 60 + $m[7] / 3600;
    if ($m[8] === 'W') $lng = -$lng;

    return [round($lat, 8), round($lng, 8)];
}

$spreadsheet = IOFactory::load(__DIR__ . '/../Kelengkapan Data/LOKASI CABANG.xlsx');
$sheet = $spreadsheet->getActiveSheet();
$rows = $sheet->toArray(null, true, true, true);

$updated = 0;
$skipped = 0;
$notFound = 0;

foreach ($rows as $i => $row) {
    $values = array_values($row);
    // Column A: Kode, Column D: Koordinat DMS
    $code = trim((string)($values[0] ?? ''));
    $dmsStr = trim((string)($values[3] ?? ''));

    // Skip header row
    if ($i === 1 || empty($code)) continue;

    $outlet = DB::table('outlets')->where('code', $code)->first();
    if (!$outlet) {
        echo "⚠️  Outlet tidak ditemukan di database: $code\n";
        $notFound++;
        continue;
    }

    if (empty($dmsStr)) {
        echo "⏭️  $code — Tidak ada koordinat, dibiarkan NULL (absen global)\n";
        $skipped++;
        continue;
    }

    $coords = dmsToDecimal($dmsStr);
    if (!$coords) {
        echo "❌ $code — Gagal parse koordinat: $dmsStr\n";
        $skipped++;
        continue;
    }

    [$lat, $lng] = $coords;

    DB::table('outlets')->where('code', $code)->update([
        'coord_lat'    => $lat,
        'coord_long'   => $lng,
        'radius_check' => 100, // 100 meter tolerance sesuai permintaan
        'updated_at'   => now(),
    ]);

    echo "✅ $code — Lat: $lat, Long: $lng (radius 100m)\n";
    $updated++;
}

echo "\n========================================\n";
echo "Selesai! Updated: $updated | No Coords (Global): $skipped | Not Found in DB: $notFound\n";
