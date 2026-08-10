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
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('menu_key')->unique();
            $table->string('menu_name');
            $table->string('category');
            $table->text('allowed_roles')->nullable();
            $table->text('allowed_positions')->nullable();
            $table->text('allowed_users')->nullable();
            $table->timestamps();
        });

        $defaults = [
            // Overview Category
            [
                'menu_key' => 'performance_outlet',
                'menu_name' => 'Performance Outlet',
                'category' => 'overview',
                'allowed_roles' => json_encode(['owner', 'manager', 'employee']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'performance_sales',
                'menu_name' => 'Performance Sales',
                'category' => 'overview',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'performance_product',
                'menu_name' => 'Performance Product',
                'category' => 'overview',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'kpi_analytics',
                'menu_name' => 'KPI & Analytics',
                'category' => 'overview',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'sales_reports',
                'menu_name' => 'Sales Reports',
                'category' => 'overview',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],

            // Financial Category
            [
                'menu_key' => 'finance_overview',
                'menu_name' => 'Keuangan',
                'category' => 'financial',
                'allowed_roles' => json_encode(['owner', 'manager']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'finance_report',
                'menu_name' => 'Mutasi Kas & Beban',
                'category' => 'financial',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'approvals_expense',
                'menu_name' => 'Approvals Biaya',
                'category' => 'financial',
                'allowed_roles' => json_encode(['owner', 'admin_saldo']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'approvals_attendance',
                'menu_name' => 'Persetujuan Absen',
                'category' => 'financial',
                'allowed_roles' => json_encode(['owner', 'manager']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'payroll',
                'menu_name' => 'Payroll',
                'category' => 'financial',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],

            // Management Category
            [
                'menu_key' => 'mgmt_employees',
                'menu_name' => 'Employees',
                'category' => 'management',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'mgmt_users',
                'menu_name' => 'Kelola User',
                'category' => 'management',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'mgmt_attendance_recap',
                'menu_name' => 'Rekap Absensi',
                'category' => 'management',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'mgmt_positions',
                'menu_name' => 'Jabatan & Gaji',
                'category' => 'management',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'mgmt_outlets',
                'menu_name' => 'Outlets',
                'category' => 'management',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'mgmt_system_access',
                'menu_name' => 'Akses Sistem',
                'category' => 'management',
                'allowed_roles' => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],

            // Absensi Saya Category
            [
                'menu_key' => 'my_attendance_daily',
                'menu_name' => 'Absensi Harian',
                'category' => 'my_attendance',
                'allowed_roles' => json_encode(['owner', 'manager', 'employee']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'my_attendance_history',
                'menu_name' => 'Riwayat Absensi',
                'category' => 'my_attendance',
                'allowed_roles' => json_encode(['owner', 'manager', 'employee']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],

            // Keuangan Personal Category
            [
                'menu_key' => 'my_payslip',
                'menu_name' => 'Slip Gaji Digital',
                'category' => 'self_service',
                'allowed_roles' => json_encode(['owner', 'manager', 'employee']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
            [
                'menu_key' => 'my_expense_request',
                'menu_name' => 'Permohonan Beban',
                'category' => 'self_service',
                'allowed_roles' => json_encode(['owner', 'manager', 'employee']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
            ],
        ];

        foreach ($defaults as $d) {
            \Illuminate\Support\Facades\DB::table('permissions')->insert($d + [
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
