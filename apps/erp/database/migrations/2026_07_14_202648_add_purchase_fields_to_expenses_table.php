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
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('expense_type', 50)->default('beban')->after('ipos_transaction_no');
            $table->string('supplier_name')->nullable()->after('expense_type');
            $table->unsignedBigInteger('supplier_id')->nullable()->after('supplier_name');
            $table->boolean('was_rejected')->default(false)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['expense_type', 'supplier_name', 'supplier_id', 'was_rejected']);
        });
    }
};
