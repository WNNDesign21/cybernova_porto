<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        $shifts = [
            [
                'shift_name' => 'National Holiday',
                'description' => 'Karyawan yang masuk tanggal merah',
                'schedule_in' => '00:00',
                'schedule_out' => '00:00',
                'max_overtime' => 0,
                'is_office' => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'dayoff',
                'description' => 'Libur',
                'schedule_in' => '00:00',
                'schedule_out' => '00:00',
                'max_overtime' => 0,
                'is_office' => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Store Shift 1',
                'description' => 'Khusus Toko Jaga Berdua',
                'schedule_in' => '07:00',
                'schedule_out' => '16:00',
                'max_overtime' => 0,
                'is_office' => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Store Shift 2',
                'description' => 'Khusus Toko Jaga Berdua',
                'schedule_in' => '14:50',
                'schedule_out' => '23:50',
                'max_overtime' => 0,
                'is_office' => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Store Shift (CAB19, CAB06 Shift 02)',
                'description' => 'Shift toko tutup jam 23:00',
                'schedule_in' => '14:00',
                'schedule_out' => '23:00',
                'max_overtime' => 0,
                'is_office' => false,
                'is_global_store' => false,
                'allowed_outlets' => 'CAB19,CAB06',
            ],
            [
                'shift_name' => 'Store Shift Longshift 02 (IN 08)',
                'description' => 'Shift toko longshift 5 jam lembur',
                'schedule_in' => '08:00',
                'schedule_out' => '17:00',
                'max_overtime' => 5,
                'is_office' => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Office Shift 1',
                'description' => 'Shift kantor 1',
                'schedule_in' => '07:00',
                'schedule_out' => '16:00',
                'max_overtime' => 0,
                'is_office' => true,
                'is_global_store' => false,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Office Shift 2',
                'description' => 'Shift kantor CS luar',
                'schedule_in' => '09:00',
                'schedule_out' => '18:00',
                'max_overtime' => 0,
                'is_office' => true,
                'is_global_store' => false,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Office Shift 3 SALES',
                'description' => 'Shift khusus tim sales',
                'schedule_in' => '08:00',
                'schedule_out' => '17:00',
                'max_overtime' => 0,
                'is_office' => true,
                'is_global_store' => false,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Office Shift 4 CS',
                'description' => 'Shift khusus tim customer service',
                'schedule_in' => '16:00',
                'schedule_out' => '01:00',
                'max_overtime' => 0,
                'is_office' => true,
                'is_global_store' => false,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Office Gudang Stok',
                'description' => 'Shift khusus staf gudang',
                'schedule_in' => '13:00',
                'schedule_out' => '22:00',
                'max_overtime' => 0,
                'is_office' => true,
                'is_global_store' => false,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Store Shift 1 (Toko 3-4 Orang)',
                'description' => 'Shift toko 1 (3-4 orang)',
                'schedule_in' => '06:30',
                'schedule_out' => '15:30',
                'max_overtime' => 0,
                'is_office' => false,
                'is_global_store' => false,
                'allowed_outlets' => 'CAB02,CAB03,CAB05,CAB08,CAB11',
            ],
            [
                'shift_name' => 'Store Shift 2 (Toko 3-4 Orang)',
                'description' => 'Shift toko 2 (3-4 orang)',
                'schedule_in' => '14:30',
                'schedule_out' => '23:30',
                'max_overtime' => 0,
                'is_office' => false,
                'is_global_store' => false,
                'allowed_outlets' => 'CAB02,CAB03,CAB05,CAB08,CAB11',
            ],
            [
                'shift_name' => 'Longshift IN 06:30 (06:30 - 20:30)',
                'description' => 'Shift toko longshift 5 jam lembur',
                'schedule_in' => '06:30',
                'schedule_out' => '15:30',
                'max_overtime' => 5,
                'is_office' => false,
                'is_global_store' => false,
                'allowed_outlets' => 'CAB02,CAB03,CAB05,CAB08,CAB11',
            ],
            [
                'shift_name' => 'Store Shift Longshift (BR)',
                'description' => 'Shift toko longshift 1 orang',
                'schedule_in' => '08:00',
                'schedule_out' => '17:00',
                'max_overtime' => 5,
                'is_office' => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name' => 'Store Shift Longshift CAB51 & CAB56 (07:00 - 19:00)',
                'description' => 'Shift toko longshift 3 jam lembur',
                'schedule_in' => '07:00',
                'schedule_out' => '16:00',
                'max_overtime' => 3,
                'is_office' => false,
                'is_global_store' => false,
                'allowed_outlets' => 'CAB51,CAB56',
            ],
            [
                'shift_name' => 'Store Shift 2 CAB 51 & 56 (18:00 - 03:00)',
                'description' => 'Shift toko malam',
                'schedule_in' => '18:00',
                'schedule_out' => '03:00',
                'max_overtime' => 0,
                'is_office' => false,
                'is_global_store' => false,
                'allowed_outlets' => 'CAB51,CAB56',
            ]
        ];

        foreach ($shifts as $shift) {
            DB::table('shifts')->updateOrInsert(
                ['shift_name' => $shift['shift_name']],
                [
                    'description' => $shift['description'],
                    'schedule_in' => $shift['schedule_in'],
                    'schedule_out' => $shift['schedule_out'],
                    'max_overtime' => $shift['max_overtime'],
                    'is_office' => $shift['is_office'],
                    'is_global_store' => $shift['is_global_store'],
                    'allowed_outlets' => $shift['allowed_outlets'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
