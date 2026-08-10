<?php

// include autoloader Laravel
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Expense;
use Illuminate\Support\Facades\DB;

echo "=== MEMULAI ANALISIS DATA BEBAN REJECTED ===\n\n";

// Ambil semua data expenses yang statusnya rejected
$rejectedExpenses = Expense::where('status', 'rejected')->get();

$affectedCount = 0;
$dryRun = false; // Ubah ke false jika ingin langsung memperbaiki status di database

if (isset($argv[1]) && $argv[1] === '--execute') {
    $dryRun = false;
    echo "MODE: EKSEKUSI LANGSUNG (PERBAIKAN AKTIF)\n";
} else {
    $dryRun = true;
    echo "MODE: SIMULASI (DRY-RUN). Jalankan dengan argument '--execute' untuk menyimpan perubahan.\n";
}

echo "Ditemukan " . $rejectedExpenses->count() . " data beban berstatus REJECTED.\n\n";

foreach ($rejectedExpenses as $expense) {
    $hasProof = false;
    $proofType = '';
    
    // Periksa apakah kolom payment_proof_img memiliki isi
    if (!empty($expense->payment_proof_img)) {
        $hasProof = true;
        // Deteksi apakah berupa teks bukti bayar (seperti transfer info) atau path file gambar
        if (str_starts_with($expense->payment_proof_img, 'text:') || preg_match('/bca|mandiri|bni|rekening|berhasil/i', $expense->payment_proof_img)) {
            $proofType = 'Text Bukti Bayar';
        } else {
            $proofType = 'File Gambar/PDF';
        }
    }
    
    // Ciri tambahan: Kolom paid_by terisi atau payment_notes terisi dengan bukti
    if ($hasProof) {
        $affectedCount++;
        echo "--------------------------------------------------------\n";
        echo "ID: " . $expense->id . "\n";
        echo "No IPOS: " . ($expense->ipos_transaction_no ?: '-') . "\n";
        echo "Outlet: " . ($expense->outlet->name ?? 'Tidak Diketahui') . " (" . ($expense->outlet->code ?? '-') . ")\n";
        echo "Tanggal Pengajuan: " . $expense->date . "\n";
        echo "Nominal: Rp " . number_format($expense->amount, 0, ',', '.') . "\n";
        echo "Keterangan: " . $expense->description . "\n";
        echo "Jenis Bukti: " . $proofType . "\n";
        echo "Isi Bukti: " . substr($expense->payment_proof_img, 0, 150) . "...\n";
        echo "Dibuat Oleh: " . ($expense->employee->user->name ?? $expense->employee_id) . "\n";
        
        if (!$dryRun) {
            // Perbaiki status menjadi paid secara aman di database
            DB::transaction(function() use ($expense) {
                $expense->update([
                    'status' => 'paid',
                    // Bersihkan catatan reject agar tidak rancu
                    'reject_notes' => null
                ]);
            });
            echo "STATUS: BERHASIL DIPULIHKAN MENJADI 'PAID'\n";
        } else {
            echo "STATUS: DETEKSI AKAN DIPULIHKAN (SIMULASI)\n";
        }
    }
}

echo "\n============================================\n";
echo "Total data yang terindikasi salah status (REJECTED padahal PAID): $affectedCount data.\n";
if ($dryRun && $affectedCount > 0) {
    echo "Gunakan perintah: php scratch/recover_expense_status.php --execute untuk memulihkan data tersebut.\n";
}
echo "=== ANALISIS SELESAI ===\n";
