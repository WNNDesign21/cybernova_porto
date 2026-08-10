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
        \DB::statement("UPDATE expenses SET payment_method = REPLACE(payment_method, 'TKTK', 'TK') WHERE payment_method LIKE 'TKTK%'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
