<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $table->string('item_name');
            $table->integer('qty')->default(1);
            $table->decimal('estimated_price', 15, 2)->default(0);
            $table->decimal('total_price', 15, 2)->default(0);
            $table->string('urgency')->default('normal'); // 'low', 'normal', 'high', 'urgent'
            $table->text('notes')->nullable();
            $table->string('attachment_url')->nullable();
            $table->string('status')->default('pending'); // 'pending', 'approved', 'rejected'
            $table->integer('current_step_order')->default(1);
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index(['outlet_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_requests');
    }
};
