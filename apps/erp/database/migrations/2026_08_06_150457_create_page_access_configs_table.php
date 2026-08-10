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
        if (!Schema::hasTable('page_access_configs')) {
            Schema::create('page_access_configs', function (Blueprint $table) {
                $table->id();
                $table->string('page_key')->index(); // e.g. owner_leave
                $table->string('target_type'); // positions | departments | employees
                $table->json('target_ids'); // array of IDs [1, 2, 3]
                $table->json('allowed_tabs')->nullable(); // ['pending_final', 'history', etc]
                $table->json('allowed_actions')->nullable(); // ['approve', 'reject', 'convert_hk', 'manual_credit', 'upmk', 'reset']
                $table->string('data_scope')->default('all'); // all | own_outlet
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('page_access_configs');
    }
};
