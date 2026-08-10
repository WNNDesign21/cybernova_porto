<?php

require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

ini_set('memory_limit', '1024M');

$outputFile = __DIR__ . '/excel_structure.txt';
$fp = fopen($outputFile, 'w');

function logMsg($msg) {
    global $fp;
    echo $msg . "\n";
    fwrite($fp, $msg . "\n");
}

$file1 = __DIR__ . '/../Kelengkapan Data/MEREK DAN JENIS BEBAN(1).xls';
$file2 = __DIR__ . '/../Kelengkapan Data/BEBAN OPRASIONAL PT.MSB TH 2026 (Jawaban).xlsx';

// 1. Read MEREK DAN JENIS BEBAN
logMsg("=== FILE 1: " . basename($file1) . " ===");
try {
    $reader = IOFactory::createReaderForFile($file1);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($file1);
    foreach ($spreadsheet->getSheetNames() as $sheetName) {
        $sheet = $spreadsheet->getSheetByName($sheetName);
        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();
        logMsg("Sheet: $sheetName (Dimensions: {$highestRow}x{$highestColumn})");
        
        $limit = min(50, $highestRow);
        for ($row = 1; $row <= $limit; $row++) {
            $rowData = [];
            for ($col = 'A'; $col <= $highestColumn; $col++) {
                $rowData[] = $sheet->getCell($col . $row)->getValue();
            }
            if (count(array_filter($rowData)) > 0) {
                logMsg("Row $row: " . implode(" | ", $rowData));
            }
        }
    }
} catch (\Exception $e) {
    logMsg("Error file 1: " . $e->getMessage());
}

// 2. Read BEBAN OPRASIONAL
logMsg("\n=== FILE 2: " . basename($file2) . " ===");
try {
    $reader = IOFactory::createReaderForFile($file2);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($file2);
    foreach ($spreadsheet->getSheetNames() as $sheetName) {
        $sheet = $spreadsheet->getSheetByName($sheetName);
        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();
        logMsg("Sheet: $sheetName (Dimensions: {$highestRow}x{$highestColumn})");
        
        $limit = min(50, $highestRow);
        for ($row = 1; $row <= $limit; $row++) {
            $rowData = [];
            for ($col = 'A'; $col <= 'P'; $col++) { // read columns A-P
                $rowData[] = $sheet->getCell($col . $row)->getValue();
            }
            if (count(array_filter($rowData)) > 0) {
                logMsg("Row $row: " . implode(" | ", $rowData));
            }
        }
    }
} catch (\Exception $e) {
    logMsg("Error file 2: " . $e->getMessage());
}

fclose($fp);
logMsg("Done! Written to $outputFile");
