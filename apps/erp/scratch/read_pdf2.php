<?php
$path = __DIR__ . '/../Kelengkapan Data/Perbaikan/Daftar_Revisi_dan_Spesifikasi_Kebutuhan_Sistem.pdf';

if (!file_exists($path)) {
    die("File not found: $path\n");
}

echo "File size: " . filesize($path) . " bytes\n\n";

$pdf = file_get_contents($path);

// Check if it's a standard PDF
echo "PDF Header: " . substr($pdf, 0, 8) . "\n\n";

// Try to find uncompressed text objects
// Look for stream data that's not compressed
preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);

echo "Found " . count($streams[1]) . " streams\n\n";

foreach ($streams[1] as $i => $stream) {
    // If stream doesn't start with binary garbage, it might be readable
    $sample = substr($stream, 0, 20);
    $printable = preg_replace('/[^\x20-\x7E\n\r\t]/', '', $sample);
    
    if (strlen($printable) > 5) {
        echo "=== READABLE STREAM $i ===\n";
        $text = preg_replace('/[^\x20-\x7E\n\r\t]/', '', $stream);
        // Extract text from Tf/Tj operators
        preg_match_all('/\(([^)]+)\)\s*Tj/', $text, $tj);
        foreach ($tj[1] as $t) {
            echo trim($t) . "\n";
        }
        preg_match_all('/\(([^)]+)\)\s*TJ/', $text, $tj2);
        foreach ($tj2[1] as $t) {
            echo trim($t) . "\n";
        }
        echo $text . "\n";
    }
}
