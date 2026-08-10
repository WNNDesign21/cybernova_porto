<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$filePath = __DIR__ . '/../Kelengkapan Data/LAPORAN ADMIN AKUTANSI 2026 v1.xlsx';
if (!file_exists($filePath)) {
    die("File not found\n");
}

$reader = IOFactory::createReaderForFile($filePath);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($filePath);

echo "Sheet Names:\n";
print_r($spreadsheet->getSheetNames());

foreach ($spreadsheet->getSheetNames() as $sheetName) {
    echo "\n--- Sheet: $sheetName ---\n";
    $sheet = $spreadsheet->getSheetByName($sheetName);
    $highestRow = min(15, $sheet->getHighestRow());
    $highestColumn = $sheet->getHighestColumn();
    for ($row = 1; $row <= $highestRow; $row++) {
        $rowData = [];
        for ($col = 'A'; $col <= 'H'; $col++) {
            $rowData[] = $sheet->getCell($col . $row)->getValue();
        }
        if (count(array_filter($rowData)) > 0) {
            echo "Row $row: " . implode(" | ", $rowData) . "\n";
        }
    }
}
