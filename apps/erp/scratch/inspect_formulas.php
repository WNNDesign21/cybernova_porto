<?php

require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

ini_set('memory_limit', '1024M');

$filePath = __DIR__ . '/../Kelengkapan Data/BEBAN OPRASIONAL PT.MSB TH 2026 (Jawaban).xlsx';
$outputFile = __DIR__ . '/formulas_structure.txt';
$fp = fopen($outputFile, 'w');

try {
    $reader = IOFactory::createReaderForFile($filePath);
    // DO NOT use setReadDataOnly(true) if we want to get the formulas!
    // Wait, let's load it without setReadDataOnly, but we must make sure it doesn't crash.
    // Actually, getValue() gets the calculated value, while getCalculatedValue() gets the formula result,
    // and getFormula() or just getRawValue() gets the formula string.
    // Let's load the spreadsheet. To prevent memory limits, we can use a row filter or chunk filter if needed, 
    // but let's see if loading it without setReadDataOnly(true) works if we increase memory limit.
    $spreadsheet = $reader->load($filePath);
    $sheet = $spreadsheet->getSheetByName('RINCIAN DATA BEBAN 2026');
    
    // Check columns and their formulas
    for ($row = 1; $row <= 10; $row++) {
        $rowFormulas = [];
        $rowValues = [];
        for ($col = 'A'; $col <= 'P'; $col++) {
            $cell = $sheet->getCell($col . $row);
            $rowFormulas[$col] = $cell->getValue();
            $rowValues[$col] = $cell->getFormattedValue();
        }
        fwrite($fp, "Row $row Values: " . json_encode($rowValues) . "\n");
        fwrite($fp, "Row $row Formulas: " . json_encode($rowFormulas) . "\n\n");
    }
} catch (\Exception $e) {
    fwrite($fp, "Error: " . $e->getMessage() . "\n");
}

fclose($fp);
echo "Done!\n";
