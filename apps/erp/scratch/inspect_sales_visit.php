<?php
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$filePath = 'Kelengkapan Data/Kunjungan Sales/Kunjungan Svp Sales Area 2026 (Jawaban).xlsx';
$spreadsheet = IOFactory::load($filePath);
$sheet = $spreadsheet->getActiveSheet();

$header = [];
foreach ($sheet->getRowIterator(1, 1) as $row) {
    foreach ($row->getCellIterator() as $cell) {
        $header[] = $cell->getValue();
    }
}

echo "HEADERS:\n";
print_r($header);

echo "\nROW 2 DATA:\n";
$row2 = [];
foreach ($sheet->getRowIterator(2, 2) as $row) {
    foreach ($row->getCellIterator() as $cell) {
        $row2[] = $cell->getValue();
    }
}
print_r($row2);
