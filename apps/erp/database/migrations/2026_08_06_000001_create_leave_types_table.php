<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->enum('pool_type', ['annual', 'special'])->default('annual');
            $table->boolean('is_paid')->default(true);
            $table->boolean('requires_document')->default(false);
            $table->unsignedTinyInteger('max_days_per_request')->nullable();
            $table->unsignedTinyInteger('special_days_allotment')->nullable()->comment('Hari jatah per-event untuk tipe special');
            $table->boolean('is_active')->default(true);
            $table->tinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        DB::table('leave_types')->insert([
            ['code' => 'annual',      'name' => 'Cuti Tahunan',           'pool_type' => 'annual',  'is_paid' => true,  'requires_document' => false, 'max_days_per_request' => null, 'special_days_allotment' => null, 'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'sick',        'name' => 'Cuti Sakit',             'pool_type' => 'annual',  'is_paid' => true,  'requires_document' => true,  'max_days_per_request' => null, 'special_days_allotment' => null, 'is_active' => true, 'sort_order' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'marriage',    'name' => 'Cuti Menikah',           'pool_type' => 'special', 'is_paid' => true,  'requires_document' => false, 'max_days_per_request' => 3,    'special_days_allotment' => 3,    'is_active' => true, 'sort_order' => 3, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'maternity',   'name' => 'Cuti Melahirkan',        'pool_type' => 'special', 'is_paid' => true,  'requires_document' => true,  'max_days_per_request' => 90,   'special_days_allotment' => 90,   'is_active' => true, 'sort_order' => 4, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'paternity',   'name' => 'Cuti Ayah',              'pool_type' => 'special', 'is_paid' => true,  'requires_document' => false, 'max_days_per_request' => 2,    'special_days_allotment' => 2,    'is_active' => true, 'sort_order' => 5, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'bereavement', 'name' => 'Cuti Duka',             'pool_type' => 'special', 'is_paid' => true,  'requires_document' => false, 'max_days_per_request' => 3,    'special_days_allotment' => 3,    'is_active' => true, 'sort_order' => 6, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
