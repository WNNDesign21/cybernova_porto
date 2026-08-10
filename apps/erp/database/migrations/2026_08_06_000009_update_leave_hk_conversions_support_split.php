<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah Cuti Pengganti ke leave_types jika belum ada
        $exists = DB::table('leave_types')->where('code', 'compensation')->exists();
        if (!$exists) {
            DB::table('leave_types')->insert([
                'code'                  => 'compensation',
                'name'                  => 'Cuti Pengganti',
                'pool_type'             => 'special',
                'is_paid'               => true,
                'requires_document'     => false,
                'max_days_per_request'  => null,
                'special_days_allotment' => null,
                'is_active'             => true,
                'sort_order'            => 7,
                'created_at'            => now(),
                'updated_at'            => now(),
            ]);
        }

        // 2. Tambah kolom alokasi split Cuti & Cash di leave_hk_conversions
        Schema::table('leave_hk_conversions', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_hk_conversions', 'days_to_leave')) {
                $table->decimal('days_to_leave', 5, 2)->default(0)->after('converted_days');
            }
            if (!Schema::hasColumn('leave_hk_conversions', 'days_to_cash')) {
                $table->decimal('days_to_cash', 5, 2)->default(0)->after('days_to_leave');
            }
            if (!Schema::hasColumn('leave_hk_conversions', 'cash_amount')) {
                $table->decimal('cash_amount', 12, 2)->default(0)->after('days_to_cash');
            }
            if (!Schema::hasColumn('leave_hk_conversions', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('cash_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leave_hk_conversions', function (Blueprint $table) {
            $table->dropColumn(['days_to_leave', 'days_to_cash', 'cash_amount', 'expiry_date']);
        });

        DB::table('leave_types')->where('code', 'compensation')->delete();
    }
};
