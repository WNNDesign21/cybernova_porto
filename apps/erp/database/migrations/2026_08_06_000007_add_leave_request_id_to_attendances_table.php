<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('leave_request_id')
                ->nullable()
                ->after('request_type')
                ->constrained('leave_requests')
                ->nullOnDelete()
                ->comment('FK ke leave_requests jika absensi ini berasal dari cuti yang diapprove');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('leave_request_id');
        });
    }
};
