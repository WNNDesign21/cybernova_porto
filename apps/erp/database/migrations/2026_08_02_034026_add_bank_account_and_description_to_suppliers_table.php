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
        Schema::table('suppliers', function (Blueprint $table) {
            if (!Schema::hasColumn('suppliers', 'bank_account_no')) {
                $table->string('bank_account_no')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('suppliers', 'description')) {
                $table->text('description')->nullable()->after('address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            if (Schema::hasColumn('suppliers', 'bank_account_no')) {
                $table->dropColumn('bank_account_no');
            }
            if (Schema::hasColumn('suppliers', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
