<?php

namespace App\Helpers;

use Carbon\Carbon;

class EmployeeLifecycleHelper
{
    public const NOT_STARTED    = 'NOT_STARTED';
    public const ACTIVE_WORK    = 'ACTIVE_WORK';
    public const CONTRACT_ENDED = 'CONTRACT_ENDED';

    private static function extractDateField($employee, string $field): ?string
    {
        if (is_array($employee)) {
            return $employee[$field] ?? null;
        }
        if (is_object($employee)) {
            return $employee->{$field} ?? $employee->getAttributes()[$field] ?? null;
        }
        return null;
    }

    /**
     * Menentukan status siklus hidup karyawan pada tanggal tertentu.
     */
    public static function getDayLifecycleStatus($employee, $date): string
    {
        if (!$employee) {
            return self::ACTIVE_WORK;
        }

        $targetDate = Carbon::parse($date)->startOfDay();

        $joinDateVal = self::extractDateField($employee, 'join_date');
        $endDateVal  = self::extractDateField($employee, 'contract_end_date') ?? self::extractDateField($employee, 'resignation_date');

        // 1. Pengecekan sebelum Tanggal Bergabung (join_date)
        if (!empty($joinDateVal)) {
            $joinDate = Carbon::parse($joinDateVal)->startOfDay();
            if ($targetDate->lt($joinDate)) {
                return self::NOT_STARTED;
            }
        }

        // 2. Pengecekan setelah Kontrak Berakhir / Resign (contract_end_date / resignation_date)
        if (!empty($endDateVal)) {
            $endDate = Carbon::parse($endDateVal)->startOfDay();
            if ($targetDate->gt($endDate)) {
                return self::CONTRACT_ENDED;
            }
        }

        return self::ACTIVE_WORK;
    }

    /**
     * Memeriksa apakah karyawan aktif bekerja pada rentang bulan/tahun tertentu.
     */
    public static function isEmployeeActiveInMonth($employee, int $month, int $year): bool
    {
        if (!$employee) {
            return false;
        }

        $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
        $monthEnd   = Carbon::create($year, $month, 1)->endOfMonth();

        $joinDateVal = self::extractDateField($employee, 'join_date');
        $endDateVal  = self::extractDateField($employee, 'contract_end_date') ?? self::extractDateField($employee, 'resignation_date');

        // Jika join_date setelah bulan ini -> Belum bergabung
        if (!empty($joinDateVal)) {
            $joinDate = Carbon::parse($joinDateVal)->startOfDay();
            if ($joinDate->gt($monthEnd)) {
                return false;
            }
        }

        // Jika contract_end_date sebelum awal bulan ini -> Sudah berakhir
        if (!empty($endDateVal)) {
            $endDate = Carbon::parse($endDateVal)->startOfDay();
            if ($endDate->lt($monthStart)) {
                return false;
            }
        }

        return true;
    }
}
