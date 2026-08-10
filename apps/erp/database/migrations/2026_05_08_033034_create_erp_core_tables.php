<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category')->nullable(); // R1, R2, R3
            $table->text('address')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('pic_name')->nullable();
            $table->time('opening_time')->default('08:00:00');
            $table->time('closing_time')->default('22:00:00');
            $table->decimal('target_monthly', 15, 2)->default(0);
            $table->decimal('coord_lat', 10, 8)->nullable();
            $table->decimal('coord_long', 11, 8)->nullable();
            $table->integer('radius_check')->default(50); // meters
            $table->string('status')->default('active'); // active, inactive, under_construction
            $table->timestamps();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('base_salary'); // Encrypted
            $table->text('meal_allw')->nullable(); // Encrypted
            $table->text('transport_allw')->nullable(); // Encrypted
            $table->json('kpi_config_json')->nullable();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('outlet_id')->constrained()->onDelete('restrict');
            $table->foreignId('position_id')->constrained()->onDelete('restrict');
            $table->text('nik'); // Encrypted
            
            // New Demographic Fields
            $table->string('place_of_birth')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable(); // male/female
            $table->string('marital_status')->nullable();
            $table->string('religion')->nullable();
            $table->string('blood_type')->nullable();
            $table->text('full_address')->nullable();
            $table->string('phone_number')->nullable();
            $table->text('npwp')->nullable(); // Encrypted
            
            $table->date('join_date');
            $table->text('bank_acc')->nullable(); // Encrypted
            $table->string('employment_status')->default('probation'); // probation, contract, permanent
            $table->string('emergency_contact')->nullable();
            $table->integer('leave_balance')->default(12);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('employee_id')->constrained();
            $table->decimal('amount', 15, 2);
            $table->string('payment_method');
            $table->string('proof_img')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->timestamp('clock_in')->nullable();
            $table->timestamp('clock_out')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('lat_long')->nullable();
            $table->string('status')->default('present');
            $table->integer('penalty_points')->default(0);
            $table->timestamps();
        });

        Schema::create('kpi_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->string('metric_id');
            $table->integer('score');
            $table->integer('period_month');
            $table->integer('period_year');
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->string('category_id');
            $table->decimal('amount', 15, 2);
            $table->text('description')->nullable();
            $table->string('evidence_img')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->date('date');
            $table->timestamps();
        });

        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->integer('month');
            $table->integer('year');
            $table->text('base_snap'); // Snapshot of salary (Encrypted)
            $table->decimal('incentive', 15, 2)->default(0);
            $table->decimal('deduction', 15, 2)->default(0);
            $table->decimal('net_pay', 15, 2);
            $table->timestamps();
        });

        Schema::create('cash_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->decimal('amount', 15, 2);
            $table->integer('tenor')->default(1); // months
            $table->decimal('remaining_balance', 15, 2);
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_advances');
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('kpi_results');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('outlets');
    }
};
