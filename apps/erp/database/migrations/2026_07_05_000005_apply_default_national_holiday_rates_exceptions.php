<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Shift;
use App\Models\Employee;

return new class extends Migration
{
    public function up(): void
    {
        // Temukan semua shift libur nasional
        $nhShifts = Shift::where('shift_name', 'like', 'NATIONAL HOLIDAY%')->get();

        // Cari ID karyawan exception berdasarkan NIK / Employee Code
        $exceptions = [
            'MS239' => 5000.0, // AHMAD KURTUBI
            'MS238' => 5000.0, // EGI BUDIMAN
            'MS337' => 5000.0, // AMIR FIQI
            'MS295' => 5000.0, // ANI AFITASARI
        ];

        $employeeRates = [];
        foreach ($exceptions as $nik => $rate) {
            $emp = Employee::where('employee_code', $nik)->first();
            if ($emp) {
                $employeeRates[$emp->id] = $rate;
            }
        }

        // Terapkan ke setiap shift National Holiday
        foreach ($nhShifts as $shift) {
            // Karena defaultnya store 5000 dan office 12500, kita set upah kustom personal untuk exceptions saja
            // Sedangkan office default akan otomatis diselesaikan oleh fallback code di helper (12.500).
            $customOvertimeRates = [
                'positions' => [],
                'departments' => [],
                'employees' => $employeeRates,
            ];

            $shift->update([
                'custom_overtime_rates' => $customOvertimeRates
            ]);
        }
    }

    public function down(): void
    {
        // No rollback
    }
};
