<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ambil permission lama yang sudah disetup access-nya oleh user
        // Pindahkan data allowed_roles, allowed_positions, allowed_users ke key baru agar tidak hilang.
        
        $migrationMap = [
            // Old Key => New Key (sesuai target clean key yang disepakati)
            'owner_mutation_approvals' => 'approvals_mutation',
            'owner_mutation_flow_config' => 'mgmt_mutation_flow',
            'employee_complaints' => 'my_complaints',
            
            // Upload Reports yang dipecah / dispesifikasikan
            'sales_reports' => 'sales_reports_laba', // default mapping dari ipos lama ke ipos laba
        ];

        foreach ($migrationMap as $oldKey => $newKey) {
            $oldPerm = Permission::where('menu_key', $oldKey)->first();
            if ($oldPerm) {
                $newPerm = Permission::where('menu_key', $newKey)->first();
                if (!$newPerm) {
                    // Buat key baru dengan menyalin konfigurasi akses yang lama
                    Permission::create([
                        'menu_key' => $newKey,
                        'menu_name' => $this->getMenuName($newKey),
                        'category' => $oldPerm->category,
                        'allowed_roles' => $oldPerm->allowed_roles ?: [],
                        'allowed_positions' => $oldPerm->allowed_positions ?: [],
                        'allowed_users' => $oldPerm->allowed_users ?: [],
                    ]);
                } else {
                    // Update configurasi jika key baru sudah ada
                    $newPerm->update([
                        'allowed_roles' => array_merge($newPerm->allowed_roles ?: [], $oldPerm->allowed_roles ?: []),
                        'allowed_positions' => array_merge($newPerm->allowed_positions ?: [], $oldPerm->allowed_positions ?: []),
                        'allowed_users' => array_merge($newPerm->allowed_users ?: [], $oldPerm->allowed_users ?: []),
                    ]);
                }
            }
        }

        // 2. Tambahkan key baru untuk Upload Reports Otomax, Tarik Tunai, Laba Lain, & Complaints Inbox yang belum ada di database
        $newKeys = [
            'sales_reports_laba' => ['label' => 'Report IPOS (Laba)', 'cat' => 'upload_report'],
            'sales_reports_detail' => ['label' => 'Report IPOS Detail (Produk)', 'cat' => 'upload_report'],
            'upload_otomax' => ['label' => 'Report Otomax', 'cat' => 'upload_report'],
            'upload_tarik_tunai' => ['label' => 'Report Tarik Tunai', 'cat' => 'upload_report'],
            'upload_other_income' => ['label' => 'Report Laba Lain Lain', 'cat' => 'upload_report'],
            'complaints_inbox' => ['label' => 'Kotak Masuk Keluhan', 'cat' => 'keluh_kesah'],
            'my_complaints' => ['label' => 'Keluhan Saya', 'cat' => 'keluh_kesah'],
            'owner_complaints' => ['label' => 'Manajemen Keluh Kesah', 'cat' => 'keluh_kesah'],
            'approvals_mutation' => ['label' => 'Persetujuan Mutasi', 'cat' => 'approval'],
            'mgmt_mutation_flow' => ['label' => 'Alur Approval Mutasi', 'cat' => 'setting'],
        ];

        foreach ($newKeys as $key => $cfg) {
            $perm = Permission::where('menu_key', $key)->first();
            if (!$perm) {
                Permission::create([
                    'menu_key' => $key,
                    'menu_name' => $cfg['label'],
                    'category' => $cfg['cat'],
                    'allowed_roles' => [],
                    'allowed_positions' => [],
                    'allowed_users' => [],
                ]);
            } else {
                $perm->update(['category' => $cfg['cat'], 'menu_name' => $cfg['label']]);
            }
        }

        // 3. Bersihkan data-data key lama / orphaned / duplikat dari database
        $keysToDelete = [
            'manager_approvals_expense',
            'manager_finance',
            'manager_approvals_attendance',
            'manager_mutation_approvals',
            'owner_finance_expense_master',
            'owner_mutation_approvals',
            'owner_mutation_flow_config',
            'owner_upload_report_ipos',
            'owner_upload_report_ipos_laba',
            'owner_upload_report_ipos_detail',
            'owner_upload_report_other_income',
            'owner_upload_report_otomax',
            'owner_upload_report_tarik_tunai',
            'sales_reports',
            'upload_ipos',
            'employee_complaints',
        ];

        Permission::whereIn('menu_key', $keysToDelete)->delete();
    }

    public function down(): void
    {
        // No rollback needed for permission meta sync
    }

    private function getMenuName(string $key): string
    {
        return ucwords(str_replace(['_', '-'], ' ', $key));
    }
};
