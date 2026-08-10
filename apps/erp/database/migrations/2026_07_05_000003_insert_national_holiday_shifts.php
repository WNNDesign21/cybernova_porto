<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Shift;

return new class extends Migration
{
    public function up(): void
    {
        $shifts = [
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 6.30)',
                'description'     => 'Shift libur nasional jam masuk 06:30',
                'schedule_in'     => '06:30',
                'schedule_out'    => '14:30',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (LONG IN 6.30)',
                'description'     => 'Shift libur nasional longshift jam masuk 06:30',
                'schedule_in'     => '06:30',
                'schedule_out'    => '20:30',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 07)',
                'description'     => 'Shift libur nasional jam masuk 07:00',
                'schedule_in'     => '07:00',
                'schedule_out'    => '15:00',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (LONG IN 07)',
                'description'     => 'Shift libur nasional longshift jam masuk 07:00',
                'schedule_in'     => '07:00',
                'schedule_out'    => '21:00',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 08)',
                'description'     => 'Shift libur nasional jam masuk 08:00',
                'schedule_in'     => '08:00',
                'schedule_out'    => '16:00',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (LONG IN 08)',
                'description'     => 'Shift libur nasional longshift jam masuk 08:00',
                'schedule_in'     => '08:00',
                'schedule_out'    => '22:00',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 09)',
                'description'     => 'Shift libur nasional jam masuk 09:00',
                'schedule_in'     => '09:00',
                'schedule_out'    => '17:00',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 13.00)',
                'description'     => 'Shift libur nasional jam masuk 13:00',
                'schedule_in'     => '13:00',
                'schedule_out'    => '21:00',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 14.00)',
                'description'     => 'Shift libur nasional jam masuk 14:00',
                'schedule_in'     => '14:00',
                'schedule_out'    => '22:00',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 14.30)',
                'description'     => 'Shift libur nasional jam masuk 14:30',
                'schedule_in'     => '14:30',
                'schedule_out'    => '22:30',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 14.50)',
                'description'     => 'Shift libur nasional jam masuk 14:50',
                'schedule_in'     => '14:50',
                'schedule_out'    => '22:50',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
            [
                'shift_name'      => 'NATIONAL HOLIDAY (IN 16.00)',
                'description'     => 'Shift libur nasional jam masuk 16:00',
                'schedule_in'     => '16:00',
                'schedule_out'    => '00:00',
                'max_overtime'    => 4,
                'is_office'       => false,
                'is_global_store' => true,
                'allowed_outlets' => null,
            ],
        ];

        foreach ($shifts as $s) {
            Shift::updateOrCreate(
                ['shift_name' => $s['shift_name']],
                $s
            );
        }
    }

    public function down(): void
    {
        // No delete on rollback
    }
};
