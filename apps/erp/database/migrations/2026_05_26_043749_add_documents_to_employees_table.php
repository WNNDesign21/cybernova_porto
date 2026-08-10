<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('doc_ktp')->nullable()->after('npwp');
            $table->string('doc_kk')->nullable()->after('doc_ktp');
            $table->string('doc_npwp')->nullable()->after('doc_kk');
            $table->string('doc_contract')->nullable()->after('doc_npwp');
            $table->json('doc_others')->nullable()->after('doc_contract');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['doc_ktp', 'doc_kk', 'doc_npwp', 'doc_contract', 'doc_others']);
        });
    }
};
