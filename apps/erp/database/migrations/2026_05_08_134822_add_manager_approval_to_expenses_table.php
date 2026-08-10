<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('manager_approved_by')->nullable()->constrained('users');
            $table->timestamp('manager_approved_at')->nullable();
            $table->string('status')->default('pending'); // pending, manager_approved, approved, rejected
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['manager_approved_by', 'manager_approved_at', 'status']);
        });
    }
};
