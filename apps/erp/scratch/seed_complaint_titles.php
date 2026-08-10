<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\ComplaintTitle;

echo "=== SEEDING MASTER JUDUL KELUHAN (COMPLAINT TITLES) ===\n\n";

$titles = [
    [
        'title' => 'AC Toko Rusak / Tidak Dingin',
        'description' => 'Kendala pada unit pendingin ruangan di outlet fisik.'
    ],
    [
        'title' => 'Printer Kasir / POS Bermasalah',
        'description' => 'Printer struk kasir macet, mati total, atau tidak terdeteksi.'
    ],
    [
        'title' => 'Selisih Stok Barang (Opname)',
        'description' => 'Ditemukan ketidakcocokan antara stok fisik dengan data sistem.'
    ],
    [
        'title' => 'Koneksi Internet Toko Lambat / Mati',
        'description' => 'Gangguan jaringan internet provider yang mengganggu operasional POS.'
    ],
    [
        'title' => 'Koreksi Absensi & Jam Lembur',
        'description' => 'Kesalahan pencatatan absensi harian atau waktu lembur karyawan.'
    ],
    [
        'title' => 'Kerusakan Peralatan Toko / Kebersihan',
        'description' => 'Sapul, pel, lampu mati, pintu rusak, dll.'
    ],
];

foreach ($titles as $t) {
    ComplaintTitle::updateOrCreate(
        ['title' => $t['title']],
        ['description' => $t['description']]
    );
    echo "Ditambahkan/Update: '{$t['title']}' ✅\n";
}

echo "\nSeeding master judul keluhan berhasil diselesaikan! 🚀\n";
