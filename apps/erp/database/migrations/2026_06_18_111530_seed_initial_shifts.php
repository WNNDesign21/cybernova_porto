<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $shifts = [
            [
                'shift_name' => 'National Holiday',
                'description' => 'Karyawan yang masuk tanggal merah',
                'schedule_in' => '00:00',
                'schedule_out' => '00:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'dayoff',
                'description' => 'Libur',
                'schedule_in' => '00:00',
                'schedule_out' => '00:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Store Shift 1',
                'description' => 'Khusus Toko Jaga Berdua',
                'schedule_in' => '07:00',
                'schedule_out' => '16:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Store Shift 2',
                'description' => 'Khusus Toko Jaga Berdua',
                'schedule_in' => '14:50',
                'schedule_out' => '23:50',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Store Shift (CAB19, CAB06 Shift 02)',
                'description' => 'Toko untuk yang tutup pada jam 23:00 (CAB06, CAB19)',
                'schedule_in' => '14:00',
                'schedule_out' => '23:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Store Shift Longshift 02 (IN 08)',
                'description' => 'Toko yang longsif di jaga dengan 2 Orang dan 1 Oang nya libur, kemudian orang tersebut mengambil lembur 5 jam',
                'schedule_in' => '08:00',
                'schedule_out' => '17:00',
                'max_overtime' => 5,
            ],
            [
                'shift_name' => 'Office Shift 1',
                'description' => 'Khusus Karyawan Office',
                'schedule_in' => '07:00',
                'schedule_out' => '16:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Office Shift 2',
                'description' => 'Khusus Karyawan Office, selain CS',
                'schedule_in' => '09:00',
                'schedule_out' => '18:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Office Shift 3 SALES',
                'description' => 'Khusus Sales',
                'schedule_in' => '08:00',
                'schedule_out' => '17:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Office Shift 4 CS',
                'description' => 'Khusus CS',
                'schedule_in' => '16:00',
                'schedule_out' => '01:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Office Gudang Stok',
                'description' => 'Khusus Karyawan Office',
                'schedule_in' => '13:00',
                'schedule_out' => '22:00',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Store Shift 1 (Toko 3-4 Orang)',
                'description' => 'TOKO KHUSUS CAB02, CAB03, CAB05, CAB08, CAB11',
                'schedule_in' => '06:30',
                'schedule_out' => '15:30',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Store Shift 2 (Toko 3-4 Orang)',
                'description' => 'TOKO KHUSUS CAB02, CAB03, CAB05, CAB08, CAB11',
                'schedule_in' => '14:30',
                'schedule_out' => '23:30',
                'max_overtime' => 0,
            ],
            [
                'shift_name' => 'Longshift IN 06:30 (06:30 - 20:30)',
                'description' => 'TOKO KHUSUS CAB02, CAB03, CAB05, CAB08, CAB11',
                'schedule_in' => '06:30',
                'schedule_out' => '15:30',
                'max_overtime' => 5,
            ],
            [
                'shift_name' => 'Store Shift Longshift (BR)',
                'description' => 'Khusus Toko Longshift/ yang dijaga 1 orang',
                'schedule_in' => '08:00',
                'schedule_out' => '17:00',
                'max_overtime' => 5,
            ],
            [
                'shift_name' => 'Store Shift Longshift CAB51 & CAB56 (07:00 - 19:00)',
                'description' => 'KHUSUS UNTUK CABANG 51 DAN 56 (DURASI 3 JAM)',
                'schedule_in' => '07:00',
                'schedule_out' => '16:00',
                'max_overtime' => 3,
            ],
            [
                'shift_name' => 'Store Shift 2 CAB 51 & 56 (18:00 - 03:00)',
                'description' => 'TOKO KHUSUS CABANG 51 DAN 56',
                'schedule_in' => '18:00',
                'schedule_out' => '03:00',
                'max_overtime' => 0,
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
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('shifts')->truncate();
    }
};
