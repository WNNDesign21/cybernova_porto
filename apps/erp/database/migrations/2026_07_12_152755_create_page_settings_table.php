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
        Schema::create('page_settings', function (Blueprint $table) {
            $table->id();
            $table->string('page_key')->index(); // e.g., 'department_mgmt'
            $table->string('role')->index();     // e.g., 'DEP HRD', 'owner', 'manager', 'karyawan'
            $table->json('allowed_actions')->nullable(); // e.g., ['create', 'edit', 'delete']
            $table->json('custom_settings')->nullable(); // e.g., limit nominal
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('page_settings');
    }
};
