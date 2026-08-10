<?php
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

$spreadsheet = IOFactory::load('Kelengkapan Data/Laba Lain-Lain/TAMBAHAN LAIN LAIN.xlsx');
$sheet = $spreadsheet->getActiveSheet();

$headerRow = [];
for ($j = 1; $j <= 15; $j++) {
    $val = $sheet->getCellByColumnAndRow($j, 1)->getValue();
    if ($val) {
        if (is_numeric($val)) {
            $date = Date::excelToDateTimeObject($val);
            $headerRow[] = $date->format('Y-m-d') . " (orig: $val)";
        } else {
            $headerRow[] = $val;
        }
    }
}
echo "Header: " . implode(' | ', $headerRow) . "\n";
