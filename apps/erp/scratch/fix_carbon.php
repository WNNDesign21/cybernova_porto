<?php
$file = 'resources/views/livewire/owner/financial-analysis.blade.php';

if (!file_exists($file)) {
    die("File template tidak ditemukan.\n");
}

$content = file_get_contents($file);

// Standarisasi pemanggilan Carbon agar selalu menggunakan fully-qualified namespace (\Carbon\Carbon::)
// Hindari duplikasi jika sebelumnya sudah ditulis \Carbon\Carbon::
$content = str_replace('\Carbon\Carbon::', 'Carbon::', $content);
$content = str_replace('Carbon::', '\Carbon\Carbon::', $content);

file_put_contents($file, $content);
echo "Berhasil memperbarui pemanggilan class Carbon di template.\n";
