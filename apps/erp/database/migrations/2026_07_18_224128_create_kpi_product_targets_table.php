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
        Schema::create('kpi_product_targets', function (Blueprint $table) {
            $table->id();
            $table->string('target_name');
            $table->string('product_keywords'); // kata kunci pencarian produk dipisahkan koma
            $table->integer('target_qty')->default(0);
            $table->decimal('target_amount', 15, 2)->default(0);
            $table->string('period_month', 7); // format Y-m
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_product_targets');
    }
};
