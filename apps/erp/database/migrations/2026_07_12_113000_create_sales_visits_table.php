<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('sales_visits', function (Blueprint $table) {
            $table->id();
            $table->string('visit_no', 20)->unique();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->date('date');
            
            // Pelayan Toko
            $table->string('shop_attendant_1');
            $table->string('shop_attendant_2')->nullable();
            
            // Setoran Saldo & Bukti
            $table->decimal('deposit_amount', 15, 2)->default(0);
            $table->string('deposit_proof_img')->nullable();
            
            // Kondisi & Ceklis Operasional
            $table->string('is_order_sent')->default('ya'); // ya/tidak
            $table->string('is_voucher_suspicious')->default('Tidak');
            $table->string('is_audit_requested')->default('Tidak');
            $table->string('is_expired_checked')->default('YA');
            $table->string('expired_card_found')->nullable();
            $table->decimal('shop_capital_amount', 15, 2)->default(0);
            $table->string('is_capital_safe')->default('Aman');
            $table->decimal('capital_remaining', 15, 2)->default(0);
            $table->string('is_goods_displayed')->default('Aman');
            $table->string('is_stock_safe')->default('Ya');
            $table->text('display_loss_notes')->nullable();
            $table->string('is_shop_clean')->default('Aman');
            $table->string('is_trash_clean')->default('Aman');
            
            // Piutang Karyawan
            $table->string('is_receivable_checked')->default('Ya');
            $table->text('receivable_notes')->nullable();
            
            // Pelayanan
            $table->string('is_well_dressed')->default('Ya');
            $table->string('is_offering_products')->default('Ya');
            $table->string('is_prime_service')->default('Ya');
            $table->string('is_product_knowledge_good')->default('Ya');
            $table->string('questioned_product')->nullable();

            // Catatan untuk Departemen (Disposisi)
            $table->text('server_dept_notes')->nullable();
            $table->text('warehouse_dept_notes')->nullable();
            $table->text('sales_manager_notes')->nullable();
            $table->text('trainer_notes')->nullable();
            
            // Status Alur Approval
            $table->string('status', 20)->default('pending_cs');
            
            // Log Aktor & Tanggal Approval
            $table->foreignId('verified_by_cs_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('approved_by_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('sales_visits');
    }
};
