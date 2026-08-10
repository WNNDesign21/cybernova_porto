<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel limit anggaran departemen per outlet/cabang
        Schema::create('outlet_department_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->onDelete('cascade');
            $table->foreignId('department_id')->constrained('departments')->onDelete('cascade');
            $table->decimal('limit_amount', 15, 2)->default(0);
            $table->decimal('spent_amount', 15, 2)->default(0);
            $table->string('period', 7); // Format: YYYY-MM
            $table->timestamps();

            $table->unique(['outlet_id', 'department_id', 'period'], 'limit_outlet_dept_period_unique');
        });

        // 2. Modifikasi tabel expenses untuk mendukung bukti pembayaran dari payment (Admin Saldo)
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'payment_proof_img')) {
                $table->string('payment_proof_img')->nullable()->after('evidence_img');
            }
            if (!Schema::hasColumn('expenses', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('manager_approved_at');
            }
            if (!Schema::hasColumn('expenses', 'paid_by')) {
                $table->foreignId('paid_by')->nullable()->after('manager_approved_by')->constrained('users')->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlet_department_limits');

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['paid_by']);
            $table->dropColumn(['payment_proof_img', 'paid_at', 'paid_by']);
        });
    }
};
