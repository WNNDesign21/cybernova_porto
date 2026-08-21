<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_opname_reports')) {
            Schema::table('stock_opname_reports', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_opname_reports', 'current_step_order')) {
                    $table->integer('current_step_order')->default(1)->after('status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_opname_reports')) {
            Schema::table('stock_opname_reports', function (Blueprint $table) {
                if (Schema::hasColumn('stock_opname_reports', 'current_step_order')) {
                    $table->dropColumn('current_step_order');
                }
            });
        }
    }
};
