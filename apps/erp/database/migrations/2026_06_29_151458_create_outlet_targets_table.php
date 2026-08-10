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
        Schema::create('outlet_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->onDelete('cascade');
            $table->date('target_month');
            $table->decimal('target_otomax', 15, 2)->default(0);
            $table->decimal('growth_otomax', 5, 2)->default(0);
            $table->decimal('target_ipos', 15, 2)->default(0);
            $table->decimal('growth_ipos', 5, 2)->default(0);
            $table->decimal('target_tarik_tunai', 15, 2)->default(0);
            $table->decimal('growth_tarik_tunai', 5, 2)->default(0);
            $table->integer('employee_count')->default(0);
            $table->timestamps();

            $table->unique(['outlet_id', 'target_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlet_targets');
    }
};
