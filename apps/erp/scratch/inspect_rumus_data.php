<?php

require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

ini_set('memory_limit', '1024M');

$filePath = __DIR__ . '/../Kelengkapan Data/BEBAN OPRASIONAL PT.MSB TH 2026 (Jawaban).xlsx';
$outputFile = __DIR__ . '/rumus_data_structure.txt';
$fp = fopen($outputFile, 'w');

try {
    $reader = IOFactory::createReaderForFile($filePath);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($filePath);
    $sheet = $spreadsheet->getSheetByName('RUMUS DATA');
    
    $highestRow = $sheet->getHighestRow();
    $highestColumn = $sheet->getHighestColumn();
    fwrite($fp, "RUMUS DATA Dimensions: {$highestRow}x{$highestColumn}\n\n");
    
    for ($row = 1; $row <= 60; $row++) {
        $rowData = [];
        for ($col = 'A'; $col <= 'N'; $col++) {
            $rowData[] = $sheet->getCell($col . $row)->getValue();
        }
        if (count(array_filter($rowData)) > 0) {
            fwrite($fp, "Row $row: " . implode(" | ", $rowData) . "\n");
        }
    }
} catch (\Exception $e) {
    fwrite($fp, "Error: " . $e->getMessage() . "\n");
}

fclose($fp);
echo "Done!\n";
