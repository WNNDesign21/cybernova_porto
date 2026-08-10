<?php
$logPath = __DIR__ . '/../storage/logs/laravel.log';
if (!file_exists($logPath)) {
    echo "Log file not found.\n";
    exit;
}
$lines = file($logPath);
$totalLines = count($lines);

echo "Searching backwards from the end of the log (total lines: {$totalLines})...\n";

$printed = 0;
for ($i = $totalLines - 1; $i >= 0; $i--) {
    $line = $lines[$i];
    if (str_contains($line, 'isVirtual')) {
        continue;
    }
    // Print lines containing ERROR or exception
    if (str_contains($line, 'local.ERROR') || str_contains($line, 'exception') || str_contains($line, 'Error:')) {
        echo "Line {$i}: " . substr($line, 0, 500) . "\n";
        $printed++;
        if ($printed > 15) {
            break;
        }
    }
}
