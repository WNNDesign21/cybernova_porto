<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_requests', 'paid_by')) {
                $table->foreignId('paid_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchase_requests', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('paid_by');
            }
            if (!Schema::hasColumn('purchase_requests', 'payment_proof_file')) {
                $table->string('payment_proof_file')->nullable()->after('paid_at');
            }
            if (!Schema::hasColumn('purchase_requests', 'payment_notes')) {
                $table->text('payment_notes')->nullable()->after('payment_proof_file');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropForeign(['paid_by']);
            $table->dropColumn(['paid_by', 'paid_at', 'payment_proof_file', 'payment_notes']);
        });
    }
};
