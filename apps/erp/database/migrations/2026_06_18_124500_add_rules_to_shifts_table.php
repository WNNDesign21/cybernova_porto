<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->boolean('is_office')->default(false)->after('max_overtime');
            $table->boolean('is_global_store')->default(true)->after('is_office');
            $table->text('allowed_outlets')->nullable()->after('is_global_store');
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropColumn(['is_office', 'is_global_store', 'allowed_outlets']);
        });
    }
};
