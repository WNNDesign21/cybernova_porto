<?php

namespace App\Services;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceService
{
    /**
     * Mengembalikan Collection attendance "winner" per tanggal.
     */
    public static function getEffectiveAttendances(
        int $employeeId,
        Carbon $startDate,
        Carbon $endDate
    ): Collection {
        $startStr = $startDate->toDateString() . ' 00:00:00';
        $endStr   = $endDate->toDateString() . ' 23:59:59';
        $startDateOnly = $startDate->toDateString();
        $endDateOnly   = $endDate->toDateString();

        $attendances = Attendance::where('employee_id', $employeeId)
            ->where(function($q) use ($startStr, $endStr, $startDateOnly, $endDateOnly) {
                $q->where(function($sub) use ($startStr, $endStr) {
                    $sub->whereNotNull('clock_in')
                        ->whereBetween('clock_in', [$startStr, $endStr]);
                })->orWhere(function($sub) use ($startStr, $endStr) {
                    $sub->whereNull('clock_in')
                        ->whereNotNull('clock_out')
                        ->whereBetween('clock_out', [$startStr, $endStr]);
                })->orWhere(function($sub) use ($startDateOnly, $endDateOnly) {
                    $sub->whereNull('clock_in')
                        ->whereNull('clock_out')
                        ->whereBetween('created_at', [$startDateOnly . ' 00:00:00', $endDateOnly . ' 23:59:59']);
                });
            })
            ->get()
            ->sortBy(function($att) {
                $statusPriority = [
                    'tier2_approved' => 40,
                    'tier1_approved' => 30,
                    'pending' => 20,
                    'rejected' => 10,
                ];
                $p1 = $statusPriority[$att->approval_status] ?? 0;
                
                $typePriority = [
                    'forgot' => 6,
                    'sick' => 5,
                    'leave' => 4,
                    'present' => 3,
                    'dayoff' => 2,
                ];
                $p2 = $typePriority[$att->status] ?? 0;
                
                return $p1 + $p2;
            });

        $effective = collect();
        foreach ($attendances as $att) {
            $key = null;
            if ($att->clock_in) {
                $key = Carbon::parse($att->clock_in)->format('Y-m-d');
            } elseif ($att->clock_out) {
                $key = Carbon::parse($att->clock_out)->format('Y-m-d');
            } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $att->notes ?? '', $matches)) {
                $key = $matches[1];
            } else {
                $key = Carbon::parse($att->created_at)->format('Y-m-d');
            }
            $effective->put($key, $att);
        }

        return $effective;
    }

    /**
     * Memisahkan attendance menjadi approved (tier2_approved) dan pending (non tier2_approved).
     */
    public static function splitApprovedPending(Collection $effectiveAttendances): array
    {
        $approved = collect();
        $pending = collect();

        foreach ($effectiveAttendances as $key => $att) {
            // 'tier2_approved' = absensi reguler final approved
            // 'approved'       = attendance yang dibuat otomatis oleh sistem cuti (leave)
            if ($att->approval_status === 'tier2_approved' || $att->approval_status === 'approved') {
                $approved->put($key, $att);
            } else {
                $pending->put($key, $att);
            }
        }

        return [
            'approved' => $approved,
            'pending' => $pending
        ];
    }
}
