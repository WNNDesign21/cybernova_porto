<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->after('outlet_id')->constrained('employees')->onDelete('set null');
            $table->string('payment_method')->nullable()->after('amount');
            $table->string('cost_center')->nullable()->after('payment_method');
            $table->string('brand_code')->nullable()->after('cost_center');
            $table->string('category_code')->nullable()->after('brand_code');
            $table->string('ipos_transaction_no')->nullable()->after('category_code');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropColumn([
                'employee_id',
                'payment_method',
                'cost_center',
                'brand_code',
                'category_code',
                'ipos_transaction_no',
            ]);
        });
    }
};
