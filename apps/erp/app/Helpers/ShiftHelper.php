<?php

namespace App\Helpers;

use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ShiftHelper
{
    public static function getShifts()
    {
        return Cache::remember('all_shifts', 3600, function() {
            $shifts = [];
            foreach (Shift::where('is_active', true)->get() as $s) {
                $key = strtolower(trim($s->shift_name));
                $shifts[$key] = [
                    'in' => $s->schedule_in ? substr($s->schedule_in, 0, 5) : '00:00',
                    'out' => $s->schedule_out ? substr($s->schedule_out, 0, 5) : '00:00',
                    'max_overtime' => (int)$s->max_overtime,
                    'is_office' => (bool)$s->is_office,
                    'is_global_store' => (bool)$s->is_global_store,
                    'allowed_outlets' => $s->allowed_outlets,
                    'allowed_positions' => $s->allowed_positions
                ];
            }
            return $shifts;
        });
    }

    public static function getHolidays2026()
    {
        return [
            '2026-01-01', // Tahun Baru 2026 Masehi
            '2026-01-16', // Isra Mi'raj Nabi Muhammad S.A.W.
            '2026-02-16', // Cuti Bersama Imlek
            '2026-02-17', // Tahun Baru Imlek
            '2026-03-18', // Cuti Bersama Nyepi
            '2026-03-19', // Hari Suci Nyepi
            '2026-03-20', // Cuti Bersama Idul Fitri
            '2026-03-21', // Idul Fitri Hari 1
            '2026-03-22', // Idul Fitri Hari 2
            '2026-03-23', // Cuti Bersama Idul Fitri
            '2026-03-24', // Cuti Bersama Idul Fitri
            '2026-04-03', // Wafat Yesus Kristus
            '2026-04-05', // Paskah
            '2026-05-01', // Hari Buruh Internasional
            '2026-05-14', // Kenaikan Yesus Kristus
            '2026-05-15', // Cuti Bersama Kenaikan
            '2026-05-27', // Hari Raya Idul Adha
            '2026-05-28', // Cuti Bersama Idul Adha
            '2026-05-31', // Hari Raya Waisak
            '2026-06-01', // Hari Lahir Pancasila
            '2026-06-16', // Tahun Baru Islam
            '2026-07-05', // TEST / TODAY (For testing purpose if needed, otherwise omit)
            '2026-08-17', // Hari Proklamasi Kemerdekaan RI
            '2026-08-25', // Maulid Nabi Muhammad S.A.W.
            '2026-12-24', // Cuti Bersama Natal
            '2026-12-25', // Hari Raya Natal
        ];
    }

    public static function isWeekend($date)
    {
        $dayOfWeek = Carbon::parse($date)->dayOfWeek;
        return $dayOfWeek === Carbon::SUNDAY;
    }

    public static function isNationalHoliday($date)
    {
        $d = Carbon::parse($date)->toDateString();
        
        // Fallback ke array hardcode jika database kosong (misal kendala SSL/jaringan saat deploy)
        if (!\App\Models\NationalHoliday::exists()) {
            return in_array($d, self::getHolidays2026());
        }
        
        return \App\Models\NationalHoliday::where('date', $d)->exists();
    }

    public static function isRedDay($date)
    {
        return self::isNationalHoliday($date);
    }

    public static function getEligibleShiftForAttendance($employee, $date, $hasClockIn, $hasClockOut)
    {
        $allShifts = self::getShifts();
        $dateStr = Carbon::parse($date)->toDateString();
        $isRed = self::isRedDay($dateStr);
        $outletId = $employee->getOutletIdForDate($dateStr);
        
        $outlet = \App\Models\Outlet::find($outletId);
        $outletCode = $outlet ? strtoupper($outlet->code) : '';

        // If today is Sunday or holiday, and there's clock in/out, check for NATIONAL HOLIDAY shifts
        if ($isRed && ($hasClockIn || $hasClockOut)) {
            // Find NATIONAL HOLIDAY shift
            foreach ($allShifts as $name => $details) {
                if (str_starts_with($name, 'national holiday')) {
                    if ($details['is_office'] && ($outletCode === 'OFFICE' || str_starts_with($outletCode, 'TKOFFICE'))) {
                        return $name;
                    }
                    if ($details['is_global_store'] && !($outletCode === 'OFFICE' || str_starts_with($outletCode, 'TKOFFICE'))) {
                        return $name;
                    }
                }
            }
        }

        // Standard shift matching
        foreach ($allShifts as $name => $details) {
            if (str_starts_with($name, 'national holiday')) {
                continue;
            }
            if ($details['allowed_outlets']) {
                $allowed = array_map('trim', explode(',', strtoupper($details['allowed_outlets'])));
                if (in_array($outletCode, $allowed)) {
                    return $name;
                }
            }
        }

        foreach ($allShifts as $name => $details) {
            if (str_starts_with($name, 'national holiday')) {
                continue;
            }
            if ($details['is_office'] && ($outletCode === 'OFFICE' || str_starts_with($outletCode, 'TKOFFICE'))) {
                return $name;
            }
        }

        foreach ($allShifts as $name => $details) {
            if (str_starts_with($name, 'national holiday')) {
                continue;
            }
            if ($details['is_global_store'] && !($outletCode === 'OFFICE' || str_starts_with($outletCode, 'TKOFFICE'))) {
                return $name;
            }
        }

        return 'dayoff';
    }

    public static function getStoreEligibleShifts($outletCode)
    {
        $allShifts = self::getShifts();
        $filtered = [];

        foreach ($allShifts as $name => $details) {
            if (str_starts_with($name, 'national holiday')) {
                continue;
            }
            if ($details['allowed_outlets']) {
                $allowed = array_map('trim', explode(',', strtoupper($details['allowed_outlets'])));
                if (in_array(strtoupper($outletCode), $allowed)) {
                    $filtered[$name] = $details;
                }
            }
            if (!empty($details['is_global_store'])) {
                $filtered[$name] = $details;
            }
        }

        return $filtered;
    }

    public static function getShiftsForOutlet($outletCode, $date = null, $positionId = null)
    {
        $outletCodeUpper = strtoupper(trim($outletCode ?? ''));
        
        // Normalisasi kode outlet karyawan (misal TKCAB51 menjadi CAB51)
        $normalizedEmployeeOutlet = $outletCodeUpper;
        if (str_starts_with($outletCodeUpper, 'TK')) {
            $normalizedEmployeeOutlet = substr($outletCodeUpper, 2);
        }
        
        $allShifts = self::getShifts();
        
        $isOffice = ($outletCodeUpper === 'OFFICE' || $normalizedEmployeeOutlet === 'OFFICE');
        
        $date = $date ?: date('Y-m-d');
        $isRed = self::isRedDay($date);

        // 1. Jika Kantor (Office)
        if ($isOffice) {
            $filtered = [];
            foreach ($allShifts as $name => $details) {
                $nameUpper = strtoupper($name);
                if ($nameUpper === 'NATIONAL HOLIDAY' || $nameUpper === 'DAYOFF') {
                    if ($nameUpper === 'NATIONAL HOLIDAY' && !$isRed) {
                        continue;
                    }
                    $filtered[$name] = $details;
                    continue;
                }
                if (!empty($details['is_office'])) {
                    $filtered[$name] = $details;
                }
            }
        } else {
            // 2. Karyawan Toko (Bukan Office)
            // Pertama, cari semua shift khusus yang diizinkan untuk outlet ini
            $specialShifts = [];
            foreach ($allShifts as $name => $details) {
                if (!empty($details['is_office'])) {
                    continue; // Skip office shifts
                }

                $allowedOutletsStr = $details['allowed_outlets'] ?? '';
                if (!empty($allowedOutletsStr)) {
                    $outlets = array_map('trim', explode(',', $allowedOutletsStr));
                    foreach ($outlets as $ot) {
                        $otUpper = strtoupper($ot);
                        // Normalisasi allowed outlet (misal TKCAB51 menjadi CAB51)
                        $normalizedAllowedOutlet = $otUpper;
                        if (str_starts_with($otUpper, 'TK')) {
                            $normalizedAllowedOutlet = substr($otUpper, 2);
                        }

                        if ($normalizedEmployeeOutlet === $normalizedAllowedOutlet) {
                            $specialShifts[$name] = $details;
                            break; // cocok, stop checking outlet lain untuk shift ini
                        }
                    }
                }
            }

            $filtered = [];
            // Selalu sertakan National Holiday (jika hari merah) & dayoff
            foreach ($allShifts as $name => $details) {
                $nameUpper = strtoupper($name);
                if ($nameUpper === 'DAYOFF') {
                    $filtered[$name] = $details;
                } elseif ($nameUpper === 'NATIONAL HOLIDAY') {
                    if ($isRed) {
                        $filtered[$name] = $details;
                    }
                }
            }

            // Sertakan semua shift khusus jika ada
            foreach ($specialShifts as $name => $details) {
                $filtered[$name] = $details;
            }

            // SELALU sertakan shift toko global untuk semua karyawan toko
            foreach ($allShifts as $name => $details) {
                if (strtoupper($name) === 'NATIONAL HOLIDAY' || strtoupper($name) === 'DAYOFF') {
                    continue; // sudah dimasukkan di atas
                }
                if (!empty($details['is_office']) && empty($details['is_global_store'])) {
                    continue; // skip office-only
                }
                if (!empty($details['is_global_store'])) {
                    $filtered[$name] = $details;
                }
            }
        }

        // Filter by position if positionId is provided or if shift is restricted
        $finalFiltered = [];
        foreach ($filtered as $name => $details) {
            $nameLower = strtolower($name);
            $isNas = str_contains($nameLower, 'nasional') || str_contains($nameLower, 'nas');
            if ($isNas && !$isRed) {
                continue; // Skip national holiday shifts on non-holiday dates
            }

            $allowedPosStr = $details['allowed_positions'] ?? '';
            if (!empty($allowedPosStr)) {
                if ($positionId === null) {
                    $finalFiltered[$name] = $details;
                } else {
                    $allowedPosIds = array_map('trim', explode(',', $allowedPosStr));
                    if (in_array((string)$positionId, $allowedPosIds)) {
                        $finalFiltered[$name] = $details;
                    }
                }
            } else {
                $finalFiltered[$name] = $details;
            }
        }

        return $finalFiltered;
    }

    public static function isLongshift($shiftName)
    {
        return str_contains(strtolower($shiftName ?? ''), 'longshift') || str_contains(strtolower($shiftName ?? ''), 'longsif');
    }

    public static function calculateAllowedOvertime($shiftName, $clockIn, $clockOut)
    {
        $allShifts = self::getShifts();
        $key = strtolower(trim($shiftName));
        if (empty($shiftName) || !isset($allShifts[$key])) {
            $in = Carbon::parse($clockIn);
            $out = Carbon::parse($clockOut);
            $hours = $in->diffInMinutes($out) / 60;
            return max(0, $hours - 9);
        }

        $details = $allShifts[$key];
        $in = Carbon::parse($clockIn);
        $out = Carbon::parse($clockOut);

        // Construct the scheduled out date time
        $scheduledOutTime = Carbon::parse($in->toDateString() . ' ' . $details['out']);
        
        // If scheduled out time is before scheduled in time, it crosses midnight
        $scheduledInTime = Carbon::parse($in->toDateString() . ' ' . $details['in']);
        if ($scheduledOutTime->lt($scheduledInTime)) {
            $scheduledOutTime->addDay();
        }

        if ($out->lt($scheduledOutTime)) {
            return 0;
        }

        $diffInHours = $scheduledOutTime->diffInMinutes($out) / 60;
        return max(0, $diffInHours);
    }

    public static function getQualifiedOvertime($shiftName, $clockIn, $clockOut)
    {
        $rawOvertime = self::calculateAllowedOvertime($shiftName, $clockIn, $clockOut);
        
        $allShifts = self::getShifts();
        $maxOvertimeLimit = 24; // default high limit
        $key = strtolower(trim($shiftName));
        if (!empty($shiftName) && isset($allShifts[$key])) {
            $maxOvertimeLimit = (int)$allShifts[$key]['max_overtime'];
        }

        $allowed = $maxOvertimeLimit > 0 ? (float)$rawOvertime : 0.0;
        return min($allowed, $maxOvertimeLimit);
    }

    public static function getLateMinutes($shiftName, $clockIn, $status = null)
    {
        // Non-present statuses are NEVER counted as late regardless of clock-in time
        $exemptStatuses = ['dayoff', 'sick', 'leave', 'national_holiday'];
        if ($status !== null && in_array(strtolower(trim($status)), $exemptStatuses)) {
            return 0;
        }

        // Dayoff, National Holiday, and Holiday shift names are also never late
        if (!empty($shiftName)) {
            $normalizedShiftName = strtolower(trim($shiftName));
            if ($normalizedShiftName === 'dayoff' || str_starts_with($normalizedShiftName, 'national holiday') || $normalizedShiftName === 'holiday') {
                return 0;
            }
        }

        $allShifts = self::getShifts();
        $key = strtolower(trim($shiftName));
        if (empty($shiftName) || !isset($allShifts[$key])) {
            return 0;
        }

        $details = $allShifts[$key];
        $in = Carbon::parse($clockIn);
        $scheduledIn = Carbon::parse($in->toDateString() . ' ' . $details['in']);

        if ($in->lte($scheduledIn)) {
            return 0;
        }

        return (int) $scheduledIn->diffInMinutes($in);
    }

    public static function calculateLatePenalty($lateMinutes)
    {
        if ($lateMinutes <= 10) {
            return 0;
        }
        if ($lateMinutes <= 20) {
            return 20000;
        }
        if ($lateMinutes <= 30) {
            return 30000;
        }
        if ($lateMinutes <= 40) {
            return 40000;
        }
        if ($lateMinutes <= 50) {
            return 50000;
        }
        return 60000;
    }

    public static function getEarlyOutMinutes($shiftName, $clockOut, $status = null)
    {
        $exemptStatuses = ['dayoff', 'sick', 'leave', 'national_holiday'];
        if ($status !== null && in_array(strtolower(trim($status)), $exemptStatuses)) {
            return 0;
        }

        if (!empty($shiftName)) {
            $normalizedShiftName = strtolower(trim($shiftName));
            if ($normalizedShiftName === 'dayoff' || str_starts_with($normalizedShiftName, 'national holiday') || $normalizedShiftName === 'holiday') {
                return 0;
            }
        }

        $allShifts = self::getShifts();
        $key = strtolower(trim($shiftName));
        if (empty($shiftName) || !isset($allShifts[$key])) {
            return 0;
        }

        $details = $allShifts[$key];
        $out = Carbon::parse($clockOut);
        
        $inDateStr = $out->toDateString();
        $scheduledIn = Carbon::parse($inDateStr . ' ' . $details['in']);
        $scheduledOut = Carbon::parse($inDateStr . ' ' . $details['out']);
        
        if ($scheduledOut->lt($scheduledIn)) {
            if ($out->format('H:i') > $details['in']) {
                $scheduledOut->addDay();
            } else {
                $scheduledIn->subDay();
            }
        }

        if ($out->gte($scheduledOut)) {
            return 0;
        }

        return (int) $out->diffInMinutes($scheduledOut);
    }

    /**
     * Smart Shift Resolver (Case-Insensitive 5-Step Cascade Matcher).
     */
    public static function resolveShift($shiftName, $employee = null, $scheduleIn = null, $scheduleOut = null)
    {
        if (empty($shiftName) && empty($scheduleIn) && !$employee) {
            return null;
        }

        $rawName = trim((string)$shiftName);
        $cleanName = preg_replace('/\*.*$/u', '', $rawName); // Hapus teks tambahan seperti *LEMBUR 3 JAM
        $cleanName = trim(preg_replace('/\s+/', ' ', $cleanName));
        $lowerClean = strtolower($cleanName);

        // Langkah 1 & 2: Exact & Clean Case-Insensitive Match di Database
        if (!empty($lowerClean)) {
            $shift = \App\Models\Shift::whereRaw('LOWER(shift_name) = ?', [$lowerClean])->first();
            if ($shift) return $shift;

            // Partial contains match (misal "BACKUP TOKO")
            $shifts = \App\Models\Shift::all();
            foreach ($shifts as $s) {
                $sLower = strtolower(trim($s->shift_name));
                if (!empty($sLower) && (str_contains($lowerClean, $sLower) || str_contains($sLower, $lowerClean))) {
                    return $s;
                }
            }
        }

        // Langkah 3: Schedule Time Match (schedule_in & schedule_out)
        if (!empty($scheduleIn)) {
            $timeIn = substr($scheduleIn, 0, 5);
            $shift = \App\Models\Shift::where('start_time', 'like', $timeIn . '%')
                ->orWhere('schedule_in', 'like', $timeIn . '%')
                ->first();
            if ($shift) return $shift;
        }

        // Langkah 4: Employee Shift Fallback
        if ($employee && $employee->shift) {
            return $employee->shift;
        }

        // Langkah 5: Strictly Safe Termination (No guesswork)
        return null;
    }

    public static function calculateOvertimePay($shiftName, $clockIn, $clockOut, $customRate = null, $employee = null, $scheduleIn = null, $overtimeHours = null)
    {
        // Parameter normalization: jika parameter ke-4 bernilai kecil (misal <= 24) maka itu adalah durasi $overtimeHours, bukan rupiah customRate
        if ($customRate !== null && (float)$customRate > 0 && (float)$customRate <= 24 && $overtimeHours === null) {
            $overtimeHours = (float)$customRate;
            $customRate = null;
        }

        $rawOvertimeMinutes = self::getQualifiedOvertime($shiftName, $clockIn, $clockOut);
        
        // Tentukan durasi jam lembur yang valid
        $hoursToCalculate = 0.0;
        if ($overtimeHours !== null && (float)$overtimeHours > 0) {
            $hoursToCalculate = (float)$overtimeHours;
        } elseif ($rawOvertimeMinutes > 0) {
            $hoursToCalculate = round($rawOvertimeMinutes / 60, 2);
        }

        if ($hoursToCalculate <= 0) {
            return 0.0;
        }

        // Resolusi Shift Cerdas (Case-Insensitive)
        $matchedShift = self::resolveShift($shiftName, $employee, $scheduleIn);

        // Tentukan Tarif Lembur Per Jam (Rate)
        $rate = null;

        if ($customRate !== null && (float)$customRate > 100) {
            $rate = (float)$customRate;
        } elseif ($employee && $matchedShift && !empty($matchedShift->custom_overtime_rates)) {
            $customRates = $matchedShift->custom_overtime_rates;
            
            if (isset($customRates['employees'][$employee->id])) {
                $rate = (float)$customRates['employees'][$employee->id];
            } else if ($employee->outlet_id && isset($customRates['outlets'][$employee->outlet_id])) {
                $rate = (float)$customRates['outlets'][$employee->outlet_id];
            } else if (isset($customRates['positions'][$employee->position_id])) {
                $rate = (float)$customRates['positions'][$employee->position_id];
            } else if ($employee->position && isset($customRates['departments'][$employee->position->department_id])) {
                $rate = (float)$customRates['departments'][$employee->position->department_id];
            }
        }

        if ($rate === null) {
            if ($matchedShift && $matchedShift->default_overtime_rate !== null && $matchedShift->default_overtime_rate > 0) {
                $rate = (float)$matchedShift->default_overtime_rate;
            } elseif ($employee && $employee->shift && $employee->shift->default_overtime_rate > 0) {
                $rate = (float)$employee->shift->default_overtime_rate;
            } else {
                // Jika shift tidak ditemukan yang cocok sama sekali -> 0 (Zero guesswork)
                $rate = 0.0;
            }
        }

        return round($hoursToCalculate * $rate, 2);
    }

    public static function isNationalHolidayShift($shiftName)
    {
        if (empty($shiftName)) {
            return false;
        }
        $nameUpper = strtoupper(trim($shiftName));
        return str_contains($nameUpper, 'NASIONAL') || str_contains($nameUpper, 'NATIONAL');
    }

    public static function calculateNationalHolidayPay(
        $clockIn,
        $clockOut,
        $employee = null,
        $scheduleIn = null,
        $scheduleOut = null,
        $customRate = null,
        $shiftName = null,
        $restMinutes = 0
    ) {
        if (empty($clockIn) || empty($clockOut)) {
            return 0.0;
        }

        $in  = Carbon::parse($clockIn);
        $out = Carbon::parse($clockOut);

        if ($out->lte($in)) {
            return 0.0;
        }

        // Calculate overlap with schedule if schedule is defined
        $actualMinutes = 0;
        if (!empty($scheduleIn) && !empty($scheduleOut)) {
            $dateStr = $in->toDateString();
            
            $schedIn = Carbon::parse($dateStr . ' ' . $scheduleIn);
            $schedOut = Carbon::parse($dateStr . ' ' . $scheduleOut);
            
            if ($schedOut->lt($schedIn)) {
                $schedOut->addDay();
            }

            // Get overlap start and end
            $overlapStart = $in->gt($schedIn) ? $in : $schedIn;
            $overlapEnd = $out->lt($schedOut) ? $out : $schedOut;

            if ($overlapEnd->gt($overlapStart)) {
                $actualMinutes = (int) $overlapStart->diffInMinutes($overlapEnd);
            }
        } else {
            $actualMinutes = (int) $in->diffInMinutes($out);
        }

        // Subtract rest minutes
        $actualMinutes = max(0, $actualMinutes - (int)$restMinutes);

        // Determine rate
        $rate = null;
        $matchedShift = null;

        if ($customRate !== null && $customRate > 0) {
            $rate = (float) $customRate;
        } else if ($employee) {
            if (!empty($shiftName)) {
                $matchedShift = \App\Models\Shift::where('shift_name', $shiftName)->first();
            } else if (!empty($scheduleIn)) {
                $matchedShift = \App\Models\Shift::where('schedule_in', substr($scheduleIn, 0, 5))->first();
            }

            if ($matchedShift && !empty($matchedShift->custom_overtime_rates)) {
                $customRates = $matchedShift->custom_overtime_rates;
                
                // Priority 1: Personal Employee ID
                if (isset($customRates['employees'][$employee->id])) {
                    $rate = (float)$customRates['employees'][$employee->id];
                }
                // Priority 2: Outlet/Cabang ID
                else if ($employee->outlet_id && isset($customRates['outlets'][$employee->outlet_id])) {
                    $rate = (float)$customRates['outlets'][$employee->outlet_id];
                }
                // Priority 3: Position ID
                else if (isset($customRates['positions'][$employee->position_id])) {
                    $rate = (float)$customRates['positions'][$employee->position_id];
                }
                // Priority 4: Department ID
                else if ($employee->position && isset($customRates['departments'][$employee->position->department_id])) {
                    $rate = (float)$customRates['departments'][$employee->position->department_id];
                }
            }
        }

        // Fallback to shift default_overtime_rate or standard defaults
        if ($rate === null) {
            if ($matchedShift === null && !empty($shiftName)) {
                $matchedShift = \App\Models\Shift::where('shift_name', $shiftName)->first();
            }

            if ($matchedShift && $matchedShift->default_overtime_rate !== null && $matchedShift->default_overtime_rate > 0) {
                $rate = (float) $matchedShift->default_overtime_rate;
            } else if ($employee) {
                $isOffice = false;
                if ($employee->outlet) {
                    $outletCodeUpper = strtoupper(trim($employee->outlet->code ?? ''));
                    if ($outletCodeUpper === 'OFFICE' || str_starts_with($outletCodeUpper, 'TKOFFICE')) {
                        $isOffice = true;
                    }
                }
                
                $exceptions = ['MS238', 'MS239', 'MS295', 'MS337'];
                if ($isOffice && !in_array($employee->employee_code, $exceptions)) {
                    $rate = 12500.0;
                } else {
                    $rate = 5000.0;
                }
            } else {
                $rate = 5000.0;
            }
        }

        return round(($actualMinutes / 60) * $rate * 2, 2);
    }
}
