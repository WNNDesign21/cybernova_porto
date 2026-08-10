<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = __DIR__ . '/../Kelengkapan Data/Tarik Tunai/TARIK TUNAI JAN 2026.xlsx';
echo "Loading file: $file\n";

try {
    $reader = IOFactory::createReaderForFile($file);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($file);
    $sheet = $spreadsheet->getActiveSheet();
    
    echo "Sheet: " . $sheet->getTitle() . "\n";
    $highestRow = 10;
    $highestColumn = $sheet->getHighestColumn();
    $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
    
    // Print column headers (A to highest)
    echo "Columns: ";
    for ($col = 1; $col <= $highestColIndex; $col++) {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
        echo "$colLetter ";
    }
    echo "\n\n";

    for ($row = 1; $row <= 15; $row++) {
        $rowData = [];
        for ($col = 1; $col <= $highestColIndex; $col++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $val = $sheet->getCell($colLetter . $row)->getValue();
            $rowData[$colLetter] = $val;
        }
        echo "Row $row: " . json_encode($rowData) . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
