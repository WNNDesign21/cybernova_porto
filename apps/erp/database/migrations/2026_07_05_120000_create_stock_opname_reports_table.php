<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();

            // Data form
            $table->date('work_date');
            $table->decimal('uang_modal', 15, 2)->default(0);
            $table->decimal('saldo_apk', 15, 2)->default(0);      // Saldo Aplikasi MSB
            $table->decimal('penjualan_acc', 15, 2)->default(0);  // Penjualan Acc Hari Ini
            $table->decimal('livin_dongle', 15, 2)->default(0);   // Livin Mercent DONGLE belum dibayar
            $table->decimal('livin_qr', 15, 2)->default(0);       // Livin Mercent QR belum dibayar
            $table->decimal('total_beban', 15, 2)->default(0);    // Total Beban belum dibayar
            $table->decimal('total_cash', 15, 2)->default(0);     // Total Uang Cash Keseluruhan
            $table->decimal('hasil', 15, 2)->nullable();           // Selisih (bisa negatif)
            $table->string('bukti_mutasi_url')->nullable();        // URL Google Drive / path file

            // Status & Review owner
            $table->enum('status', ['pending', 'reviewed', 'flagged', 'resolved'])->default('pending');
            $table->text('owner_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            // Index untuk query cepat per outlet & tanggal
            $table->index(['outlet_id', 'work_date']);
            $table->index(['employee_id', 'work_date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_reports');
    }
};
