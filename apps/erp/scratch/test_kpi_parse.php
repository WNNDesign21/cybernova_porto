<?php

require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$filePath = __DIR__ . '/../Kelengkapan Data/DASAR TARGET KPI TOKO PER HARI.xlsx';

if (!file_exists($filePath)) {
    die("File not found: $filePath\n");
}

try {
    $spreadsheet = IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray(null, true, true, true);
    $targets = [];
    foreach ($rows as $index => $row) {
        if ($index < 3) continue;
        $code = trim($row['B'] ?? '');
        if (empty($code) || $code === 'TOTAL') continue;
        
        $clean = function($val) {
            $val = str_replace(['Rp', ' ', ',', '.'], '', $val);
            return (float) $val;
        };
        
        $targets[$code] = [
            'anti_gores' => $clean($row['D'] ?? 0),
            'wook' => $clean($row['E'] ?? 0),
        ];
    }
    echo "=== CLEANED TARGETS ===\n";
    print_r($targets);
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
