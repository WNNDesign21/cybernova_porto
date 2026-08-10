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
        Schema::create('sales_summaries', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('outlet_id')->constrained()->onDelete('cascade');
            $table->integer('total_qty')->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->timestamps();

            // High-performance indexes for dashboard queries
            $table->index(['date', 'outlet_id']);
            $table->index(['employee_id', 'date']);
            // Unique constraint to prevent duplicate rollups for the same employee on the same day
            $table->unique(['date', 'employee_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_summaries');
    }
};
