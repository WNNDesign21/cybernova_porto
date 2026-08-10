<?php
$pdf = file_get_contents('Kelengkapan Data/Perbaikan/Daftar Revisi & Spesifikasi Kebutuhan Sistem.pdf');

// Extract readable text using regex on PDF stream content
preg_match_all('/\(([^\)\\\\]+(?:\\\\.[^\)\\\\]*)*)\)/', $pdf, $m);

$lines = [];
foreach ($m[1] as $t) {
    // Remove PDF escape sequences
    $clean = str_replace(['\\n', '\\r', '\\t'], [' ', ' ', ' '], $t);
    $clean = preg_replace('/\\\\./', '', $clean);
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $clean);
    $clean = trim($clean);
    if (strlen($clean) > 2) {
        $lines[] = $clean;
    }
}

echo implode("\n", $lines);
