<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('sales_visits', function (Blueprint $table) {
            $table->string('cs_transfer_proof_img')->nullable()->after('deposit_proof_img');
            $table->text('cs_notes')->nullable()->after('trainer_notes');
            $table->boolean('is_edited_by_cs')->default(false)->after('status');
            $table->foreignId('cs_edited_by_user_id')->nullable()->after('is_edited_by_cs')->constrained('users')->nullOnDelete();
            $table->timestamp('cs_edited_at')->nullable()->after('cs_edited_by_user_id');
            $table->json('edit_history')->nullable()->after('cs_edited_at');
        });
    }

    public function down(): void {
        Schema::table('sales_visits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cs_edited_by_user_id');
            $table->dropColumn(['cs_transfer_proof_img', 'cs_notes', 'is_edited_by_cs', 'cs_edited_at', 'edit_history']);
        });
    }
};
