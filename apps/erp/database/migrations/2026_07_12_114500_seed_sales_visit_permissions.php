<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Permission;

return new class extends Migration {
    public function up(): void {
        // Daftarkan menu_key baru untuk Kunjungan Sales
        $newPermissions = [
            'my_sales_visit' => [
                'menu_name' => 'Laporan Kunjungan Sales (SVP)',
                'category' => 'sales_visit',
                'allowed_roles' => ['DEP SALES', 'owner'], // Default roles yang bisa akses form input sales
            ],
            'cs_sales_visit' => [
                'menu_name' => 'Inbox Kunjungan Sales CS',
                'category' => 'sales_visit',
                'allowed_roles' => ['DEP CS', 'CS', 'owner'], // CS untuk verifikasi
            ],
            'owner_sales_visit' => [
                'menu_name' => 'Persetujuan Kunjungan Sales Owner',
                'category' => 'sales_visit',
                'allowed_roles' => ['owner'], // Owner approval
            ],
        ];

        foreach ($newPermissions as $key => $data) {
            Permission::updateOrCreate(
                ['menu_key' => $key],
                [
                    'menu_name' => $data['menu_name'],
                    'category' => $data['category'],
                    'allowed_roles' => $data['allowed_roles'],
                    'allowed_positions' => [],
                    'allowed_users' => [],
                ]
            );
        }
    }

    public function down(): void {
        Permission::whereIn('menu_key', ['my_sales_visit', 'cs_sales_visit', 'owner_sales_visit'])->delete();
    }
};
