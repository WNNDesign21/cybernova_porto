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
            $table->unsignedBigInteger('outlet_id')->nullable()->change();
            $table->json('outlets_json')->nullable()->after('outlet_id');
            $table->json('positions_json')->nullable()->after('position_id');
            $table->json('employees_json')->nullable()->after('positions_json');
            $table->json('items_json')->nullable()->after('target_name');
            $table->string('data_source', 20)->default('all')->after('target_type'); // 'all', 'ipos', 'otomax'
            $table->decimal('bonus_per_qty', 15, 2)->default(0)->after('growth_pct');
            $table->decimal('bonus_flat_amount', 15, 2)->default(0)->after('bonus_per_qty');
            $table->decimal('bonus_limit_amount', 15, 2)->default(0)->after('bonus_flat_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outlet_product_targets', function (Blueprint $table) {
            $table->dropColumn([
                'outlets_json',
                'positions_json',
                'employees_json',
                'items_json',
                'data_source',
                'bonus_per_qty',
                'bonus_flat_amount',
                'bonus_limit_amount',
            ]);
        });
    }
};
