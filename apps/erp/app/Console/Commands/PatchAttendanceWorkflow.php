<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Attendance;
use App\Models\AttendanceRule;
use Carbon\Carbon;

class PatchAttendanceWorkflow extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:patch-attendance-workflow';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Melakukan data healing untuk absensi pending yang rule_code atau pending_approver_role-nya NULL secara dinamis mengikuti tabel attendance_rules';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Data healing untuk sync key permission
        \Illuminate\Support\Facades\DB::table('permissions')
            ->where('menu_key', 'Employee Attendance_history')
            ->update(['menu_key' => 'my_attendance_history']);

        $this->info('Memulai patch data absensi pending...');

        // 1. Ambil semua data absensi yang berstatus pending / tier1_approved tetapi rule_code atau pending_approver_role-nya NULL
        $attendances = Attendance::whereIn('approval_status', ['pending', 'tier1_approved'])
            ->where(function ($q) {
                $q->whereNull('rule_code')
                  ->orWhereNull('pending_approver_role');
            })
            ->get();

        if ($attendances->isEmpty()) {
            $this->info('Tidak ada data absensi pending yang membutuhkan patch.');
            return 0;
        }

        $this->info("Menemukan {$attendances->count()} data absensi untuk diproses.");

        // Cache rules dan workflows agar tidak query berulang-ulang
        $rules = AttendanceRule::with('workflows')->get()->keyBy('rule_code');

        $updatedCount = 0;

        foreach ($attendances as $att) {
            $status = $att->status; // 'present', 'forgot', 'sick', 'leave', etc.
            $determinedRuleCode = null;

            // Tentukan rule_code berdasarkan status
            if ($status === 'forgot') {
                $determinedRuleCode = 'forgot';
            } elseif ($status === 'present') {
                // Evaluasi apakah terlambat
                // Jika data lama, kita coba periksa clock_in. Kita default ke present_normal
                $determinedRuleCode = 'present_normal';
                
                // Jika ingin deteksi keterlambatan secara mendasar dari shift (jika ada relasi ke shift):
                if ($att->clock_in) {
                    $clockInTime = Carbon::parse($att->clock_in);
                    // Ambil shift name
                    $shiftName = $att->shift_name;
                    $shift = \App\Models\Shift::where('shift_name', $shiftName)->first();
                    if ($shift && $shift->schedule_in) {
                        $schedIn = Carbon::parse($clockInTime->format('Y-m-d') . ' ' . $shift->schedule_in);
                        // Toleransi terlambat 10 menit
                        $limitTime = $schedIn->copy()->addMinutes(10);
                        if ($clockInTime->gt($limitTime)) {
                            $determinedRuleCode = 'present_late';
                        }
                    }
                }
            } else {
                // Fallback untuk status sick, leave, dayoff, dll. jika ada di database rules
                if ($rules->has($status)) {
                    $determinedRuleCode = $status;
                }
            }

            if (!$determinedRuleCode) {
                $this->warn("Absensi ID {$att->id} dengan status '{$status}' tidak memiliki pencocokan rule_code. Dilewati.");
                continue;
            }

            $rule = $rules->get($determinedRuleCode);
            if (!$rule) {
                $this->warn("Aturan absensi dengan rule_code '{$determinedRuleCode}' tidak ditemukan di database. Dilewati.");
                continue;
            }

            // Tentukan target approver_role yang tepat sesuai dengan level workflow
            $pendingRole = null;
            if ($att->approval_status === 'pending') {
                // Step 1
                $step = $rule->workflows->where('step_number', 1)->first();
                $pendingRole = $step ? $step->approver_role : null;
            } elseif ($att->approval_status === 'tier1_approved') {
                // Step 2
                $step = $rule->workflows->where('step_number', 2)->first();
                $pendingRole = $step ? $step->approver_role : null;
            }

            // Update record absensi secara presisi tanpa merusak data lainnya
            $att->update([
                'rule_code' => $determinedRuleCode,
                'pending_approver_role' => $pendingRole,
                'needs_approval' => $pendingRole ? true : false,
            ]);

            $updatedCount++;
        }

        $this->info("Berhasil memperbarui {$updatedCount} data absensi.");
        return 0;
    }
}
