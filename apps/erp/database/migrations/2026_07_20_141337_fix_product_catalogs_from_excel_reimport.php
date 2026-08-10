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
        // Kosongkan katalog agar bersih dari kode dummy "IDXXXX"
        DB::table('product_catalogs')->truncate();
    }

    public function down(): void
    {
        //
    }
};
