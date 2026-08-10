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
        Schema::table('product_catalogs', function (Blueprint $table) {
            $table->text('item_name')->change();
            $table->text('category')->nullable()->change();
            $table->text('brand')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('product_catalogs', function (Blueprint $table) {
            $table->string('item_name', 255)->change();
            $table->string('category', 255)->nullable()->change();
            $table->string('brand', 255)->nullable()->change();
        });
    }
};
