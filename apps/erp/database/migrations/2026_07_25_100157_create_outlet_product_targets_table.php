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
        Schema::create('outlet_product_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->onDelete('cascade');
            $table->date('target_month');
            $table->enum('target_type', ['category', 'brand']); // 'category' (jenis barang) / 'brand' (merek barang)
            $table->string('target_name');
            $table->decimal('target_amount', 15, 2)->default(0);
            $table->integer('target_qty')->default(0);
            $table->decimal('growth_pct', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlet_product_targets');
    }
};
