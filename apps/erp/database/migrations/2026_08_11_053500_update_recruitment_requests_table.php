<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recruitment_requests', function (Blueprint $table) {
            // Data Calon Karyawan & Login
            $table->string('candidate_name')->nullable()->after('employee_id');
            $table->string('candidate_email')->nullable()->after('candidate_name');
            $table->string('candidate_password')->nullable()->after('candidate_email');
            $table->string('employee_code')->nullable()->after('candidate_password');
            $table->foreignId('department_id')->nullable()->after('position_id')->constrained('departments')->nullOnDelete();

            // Identitas & Kontak
            $table->string('nik')->nullable()->after('department_id');
            $table->string('phone_number')->nullable()->after('nik');
            $table->enum('gender', ['male', 'female'])->default('male')->after('phone_number');
            $table->enum('employment_status', ['permanent', 'contract', 'probation'])->default('contract')->after('gender');
            $table->date('join_date')->nullable()->after('employment_status');
            $table->date('contract_end')->nullable()->after('join_date');

            // Data Pribadi Tambahan
            $table->string('place_of_birth')->nullable()->after('contract_end');
            $table->date('date_of_birth')->nullable()->after('place_of_birth');
            $table->enum('marital_status', ['single', 'married', 'divorced'])->default('single')->after('date_of_birth');
            $table->string('religion')->nullable()->after('marital_status');
            $table->string('blood_type')->nullable()->after('religion');
            $table->text('full_address')->nullable()->after('blood_type');

            // Keuangan & BPJS
            $table->string('npwp')->nullable()->after('full_address');
            $table->string('bpjs_number')->nullable()->after('npwp');
            $table->string('bank_name')->nullable()->after('bpjs_number');
            $table->string('bank_acc')->nullable()->after('bank_name');
            $table->boolean('has_bpjs')->default(false)->after('bank_acc');
            $table->decimal('bpjs_deduction', 12, 2)->nullable()->after('has_bpjs');
            $table->decimal('custom_salary', 12, 2)->nullable()->after('bpjs_deduction');
            $table->integer('working_days')->default(26)->after('custom_salary');

            // Kontak Darurat
            $table->string('emergency_contact_name')->nullable()->after('working_days');
            $table->string('emergency_contact')->nullable()->after('emergency_contact_name');

            // Dokumen Berkas & Foto Profile
            $table->string('photo_path')->nullable()->after('emergency_contact');
            $table->string('doc_ktp')->nullable()->after('photo_path');
            $table->string('doc_kk')->nullable()->after('doc_ktp');
            $table->string('doc_npwp_file')->nullable()->after('doc_kk');
            $table->string('doc_contract_file')->nullable()->after('doc_npwp_file');

            // Linked created user and employee ID after Auto-Provisioning on Final Step
            $table->foreignId('created_user_id')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->foreignId('created_employee_id')->nullable()->after('created_user_id')->constrained('employees')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('recruitment_requests', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['created_user_id']);
            $table->dropForeign(['created_employee_id']);
            $table->dropColumn([
                'candidate_name',
                'candidate_email',
                'candidate_password',
                'employee_code',
                'department_id',
                'nik',
                'phone_number',
                'gender',
                'employment_status',
                'join_date',
                'contract_end',
                'place_of_birth',
                'date_of_birth',
                'marital_status',
                'religion',
                'blood_type',
                'full_address',
                'npwp',
                'bpjs_number',
                'bank_name',
                'bank_acc',
                'has_bpjs',
                'bpjs_deduction',
                'custom_salary',
                'working_days',
                'emergency_contact_name',
                'emergency_contact',
                'photo_path',
                'doc_ktp',
                'doc_kk',
                'doc_npwp_file',
                'doc_contract_file',
                'created_user_id',
                'created_employee_id',
            ]);
        });
    }
};
