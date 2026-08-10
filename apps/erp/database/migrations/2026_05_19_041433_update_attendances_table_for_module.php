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
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('proof_img')->nullable()->after('photo_path');
            $table->text('notes')->nullable()->after('proof_img');
            $table->string('approval_status')->default('pending')->after('status');
            $table->foreignId('tier1_approved_by')->nullable()->constrained('users')->nullOnDelete()->after('approval_status');
            $table->timestamp('tier1_approved_at')->nullable()->after('tier1_approved_by');
            $table->foreignId('tier2_approved_by')->nullable()->constrained('users')->nullOnDelete()->after('tier1_approved_at');
            $table->timestamp('tier2_approved_at')->nullable()->after('tier2_approved_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['tier1_approved_by']);
            $table->dropForeign(['tier2_approved_by']);
            $table->dropColumn([
                'proof_img',
                'notes',
                'approval_status',
                'tier1_approved_by',
                'tier1_approved_at',
                'tier2_approved_by',
                'tier2_approved_at'
            ]);
        });
    }
};
