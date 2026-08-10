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
        Schema::table('outlet_product_targets', function (Blueprint $table) {
            $table->decimal('max_bonus_qty_amount', 15, 2)->default(0)->after('bonus_per_qty');
            $table->decimal('bonus_pct_amount', 8, 2)->default(0)->after('max_bonus_qty_amount');
            $table->decimal('max_bonus_pct_amount', 15, 2)->default(0)->after('bonus_pct_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outlet_product_targets', function (Blueprint $table) {
            $table->dropColumn([
                'max_bonus_qty_amount',
                'bonus_pct_amount',
                'max_bonus_pct_amount',
            ]);
        });
    }
};
