<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_expense_limits', function (Blueprint $table) {
            $table->id();
            $table->string('brand_code');
            $table->decimal('limit_amount', 15, 2)->default(0);
            $table->decimal('spent_amount', 15, 2)->default(0);
            $table->string('period', 7); // YYYY-MM
            $table->timestamps();

            $table->unique(['brand_code', 'period'], 'limit_brand_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_expense_limits');
    }
};
