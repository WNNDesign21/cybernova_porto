<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_report_id')->constrained('stock_opname_reports')->cascadeOnDelete();
            $table->integer('version')->default(1);
            
            $table->decimal('uang_modal', 15, 2)->default(0);
            $table->decimal('saldo_apk', 15, 2)->default(0);
            $table->decimal('penjualan_acc', 15, 2)->default(0);
            $table->decimal('livin_dongle', 15, 2)->default(0);
            $table->decimal('livin_qr', 15, 2)->default(0);
            $table->decimal('total_beban', 15, 2)->default(0);
            $table->decimal('total_cash', 15, 2)->default(0);
            $table->decimal('hasil', 15, 2)->nullable();
            $table->string('bukti_mutasi_url')->nullable();

            $table->string('status')->default('pending');
            $table->text('owner_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action_type')->nullable(); // 'initial_submission', 'flagged_by_owner', 'revised_by_employee'

            $table->timestamps();

            $table->index(['stock_opname_report_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_revisions');
    }
};
