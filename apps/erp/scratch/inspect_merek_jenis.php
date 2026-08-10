<?php

require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

ini_set('memory_limit', '1024M');

$filePath = __DIR__ . '/../Kelengkapan Data/MEREK DAN JENIS BEBAN(1).xls';
$outputFile = __DIR__ . '/merek_jenis_structure.txt';
$fp = fopen($outputFile, 'w');

try {
    $reader = IOFactory::createReaderForFile($filePath);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    
    $highestRow = $sheet->getHighestRow();
    $highestColumn = $sheet->getHighestColumn();
    fwrite($fp, "Dimensions: {$highestRow}x{$highestColumn}\n\n");
    
    for ($row = 1; $row <= 30; $row++) {
        $rowData = [];
        for ($col = 'A'; $col <= 'D'; $col++) {
            $rowData[] = $sheet->getCell($col . $row)->getValue();
        }
        fwrite($fp, "Row $row: " . implode(" | ", $rowData) . "\n");
    }
} catch (\Exception $e) {
    fwrite($fp, "Error: " . $e->getMessage() . "\n");
}

fclose($fp);
echo "Done!\n";
