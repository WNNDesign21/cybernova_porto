<?php
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$filePath = 'Kelengkapan Data/Aturan/Template Payroll Baru.xlsx';
if (!file_exists($filePath)) {
    die("File not found\n");
}

$spreadsheet = IOFactory::load($filePath);
foreach ($spreadsheet->getSheetNames() as $sheetName) {
    echo "=== Sheet: $sheetName ===\n";
    $sheet = $spreadsheet->getSheetByName($sheetName);
    $highestRow = $sheet->getHighestRow();
    $highestCol = $sheet->getHighestColumn();
    
    for ($row = 1; $row <= $highestRow; $row++) {
        $rowStr = "";
        $hasData = false;
        for ($col = 'A'; $col <= $highestCol; $col++) {
            $cell = $sheet->getCell($col . $row);
            $val = $cell->getValue();
            $calc = $cell->getCalculatedValue();
            $isFormula = $cell->isFormula();
            
            if ($val !== null && trim($val) !== '') {
                $hasData = true;
                $rowStr .= "[$col]: " . $calc;
                if ($isFormula) {
                    $rowStr .= " (Formula: " . $val . ")";
                }
                $rowStr .= " | ";
            }
        }
        if ($hasData) {
            echo "Row $row: $rowStr\n";
        }
    }
    echo "\n";
}
