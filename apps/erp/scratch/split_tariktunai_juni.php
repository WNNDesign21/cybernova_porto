<?php

require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Carbon\Carbon;

$filePath = 'Kelengkapan Data/Tarik Tunai/TARIK TUNAI JUNI 2026.xlsx';
if (!file_exists($filePath)) {
    echo "File tidak ditemukan\n";
    exit(1);
}

echo "Memuat data Excel induk...\n";
$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
$spreadsheet = $reader->load($filePath);
$sheet = $spreadsheet->getActiveSheet();

// Baca semua baris
$rows = [];
foreach ($sheet->getRowIterator() as $row) {
    $cellIterator = $row->getCellIterator();
    $cellIterator->setIterateOnlyExistingCells(false);
    $cells = [];
    foreach ($cellIterator as $cell) {
        $cells[] = $cell->getCalculatedValue();
    }
    $rows[] = $cells;
}

$header = $rows[0] ?? [];
$dataRows = array_slice($rows, 1);

// Buat folder output target
$outputDir = 'Kelengkapan Data/Tarik Tunai/JUNI';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

// Kelompokkan data berdasarkan tanggal (Y-m-d)
$groupedData = [];
foreach ($dataRows as $r) {
    $price = isset($r[3]) ? (float)$r[3] : 0.0;
    if ($price == 0 && empty($r[1])) continue;

    $rawDate = isset($r[0]) ? $r[0] : null;
    if (!$rawDate) continue;

    try {
        if (is_numeric($rawDate)) {
            $rowDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
        } else {
            if (strpos($rawDate, '/') !== false) {
                $rowDate = Carbon::createFromFormat('d/m/Y', trim($rawDate))->format('Y-m-d');
            } else {
                $rowDate = Carbon::parse($rawDate)->format('Y-m-d');
            }
        }
        
        $carbonDate = Carbon::parse($rowDate);
        if ($carbonDate->year !== 2026) {
            $rowDate = $carbonDate->year(2026)->format('Y-m-d');
        }
    } catch (\Exception $e) {
        continue;
    }

    $groupedData[$rowDate][] = $r;
}

echo "Menulis file harian ke folder: $outputDir...\n";

foreach ($groupedData as $dateStr => $items) {
    $outSpreadsheet = new Spreadsheet();
    $outSheet = $outSpreadsheet->getActiveSheet();
    $outSheet->setTitle('Lembaran1');

    // Tulis header
    foreach ($header as $colIdx => $val) {
        $outSheet->setCellValueByColumnAndRow($colIdx + 1, 1, $val);
    }

    // Tulis data baris
    foreach ($items as $rowIdx => $item) {
        foreach ($item as $colIdx => $val) {
            // Khusus kolom tanggal, kita format kembali sebagai teks tanggal yang valid
            if ($colIdx === 0 && !empty($val)) {
                $outSheet->setCellValueByColumnAndRow($colIdx + 1, $rowIdx + 2, $dateStr);
            } else {
                $outSheet->setCellValueByColumnAndRow($colIdx + 1, $rowIdx + 2, $val);
            }
        }
    }

    // Hitung SUM Laba di akhir sheet
    $lastRow = count($items) + 1;
    $sumRow = $lastRow + 2;
    $outSheet->setCellValue('F' . $sumRow, 'TOTAL LABA:');
    $outSheet->setCellValue('G' . $sumRow, "=SUM(G2:G$lastRow)");

    // Simpan file
    $dateObj = Carbon::parse($dateStr);
    $formattedFileName = $dateObj->format('d-m-Y') . '.xlsx';
    $outputFilePath = $outputDir . '/' . $formattedFileName;

    $writer = new Xlsx($outSpreadsheet);
    $writer->save($outputFilePath);
    
    // Hitung total laba harian untuk print logs
    $dailySum = array_sum(array_map(function($x) {
        return (float) ($x[6] ?? 3000.0);
    }, $items));
    
    echo " - File: $formattedFileName | " . count($items) . " transaksi | Total Laba: Rp " . number_format($dailySum, 2, ',', '.') . "\n";
}

echo "SELESAI: Berhasil memecah menjadi " . count($groupedData) . " file harian.\n";
