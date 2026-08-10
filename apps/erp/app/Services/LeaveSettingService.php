<?php

namespace App\Services;

use App\Models\LeavePolicy;
use Illuminate\Support\Collection;

/**
 * LeaveSettingService
 * Satu pintu untuk baca/tulis semua konfigurasi kebijakan cuti dari leave_policies table.
 * Zero hardcode — semua nilai dari database.
 */
class LeaveSettingService
{
    protected static array $cache = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (!isset(static::$cache[$key])) {
            static::$cache[$key] = LeavePolicy::getValue($key, $default);
        }
        return static::$cache[$key];
    }

    public function set(string $key, mixed $value): void
    {
        LeavePolicy::setValue($key, $value);
        unset(static::$cache[$key]); // Invalidate cache
    }

    public function getAll(): Collection
    {
        return LeavePolicy::orderBy('group')->orderBy('id')->get();
    }

    public function getGroup(string $group): Collection
    {
        return LeavePolicy::group($group)->get();
    }

    // ─── Shortcut helpers ─────────────────────────────────────────────────────

    public function probationMonths(): int
    {
        return (int) $this->get('probation_months', 3);
    }

    public function hkConversionMode(): string
    {
        return $this->get('hk_conversion_mode', 'semi_auto');
    }

    public function hkConversionRatio(): float
    {
        return (float) $this->get('hk_conversion_ratio', 1);
    }

    public function approvalLevels(): array
    {
        return $this->get('approval_levels', ['manager', 'owner']);
    }

    public function allowUrgentRequest(): bool
    {
        return (bool) $this->get('allow_urgent_request', true);
    }

    public function minRequestDaysBefore(): int
    {
        return (int) $this->get('min_request_days_before', 3);
    }

    public function annualResetDay(): int
    {
        return (int) $this->get('annual_reset_day', 1);
    }

    public function annualResetMonth(): int
    {
        return (int) $this->get('annual_reset_month', 1);
    }

    public function autoAnnualReset(): bool
    {
        return (bool) $this->get('auto_annual_reset', true);
    }

    public function maxCarryForwardDays(): int
    {
        return (int) $this->get('max_carry_forward_days', 0);
    }

    public function payoutBasis(): string
    {
        return $this->get('payout_basis', 'basic_salary');
    }

    public function excludeWeekend(): bool
    {
        return (bool) $this->get('exclude_weekend_in_leave_count', true);
    }

    public function excludeNationalHoliday(): bool
    {
        return (bool) $this->get('exclude_national_holiday_in_leave_count', true);
    }

    /** Tentukan role/target approval pertama */
    public function firstApprovalStep(): ?array
    {
        $levels = $this->approvalLevels();
        return $levels[0] ?? null;
    }

    /** Tentukan step approval berikutnya setelah step saat ini */
    public function nextApprovalStep(int $currentStepIndex): ?array
    {
        $levels = $this->approvalLevels();
        return $levels[$currentStepIndex + 1] ?? null;
    }

    /** Cek apakah user tertentu memiliki hak persetujuan cuti pada alur saat ini */
    public function hasApprovalAccess($user): bool
    {
        if (!$user) return false;
        if ($user->isOwner() || $user->role === 'DEP DIREKTUR') return true;

        $levels = $this->approvalLevels();
        $userRole = strtolower($user->role);
        $userPosId = $user->employee ? $user->employee->position_id : null;

        foreach ($levels as $step) {
            $type = $step['type'] ?? 'role';
            $target = $step['target'] ?? '';

            if ($type === 'role' && strtolower($target) === $userRole) {
                return true;
            }
            if ($type === 'position' && (int)$target === (int)$userPosId) {
                return true;
            }
        }

        return false;
    }

    /** Re-route otomatis pengajuan pending saat skema alur diubah (Smart Auto-Map) */
    public function remapPendingRequests(): int
    {
        $levels = $this->approvalLevels();
        if (empty($levels)) return 0;

        $pendingRequests = \App\Models\LeaveRequest::where('status', 'like', 'pending_%')->get();
        $updatedCount = 0;

        foreach ($pendingRequests as $req) {
            // Ekstrak index step lama dari status "pending_step_X" atau "pending_role"
            $oldStatus = $req->status;
            $stepIndex = 0; // Default ke step pertama

            if (preg_match('/pending_step_(\d+)/', $oldStatus, $matches)) {
                $stepIndex = (int)$matches[1];
            }

            // Jika step index melebihi panjang alur baru, sesuaikan ke step terakhir
            if ($stepIndex >= count($levels)) {
                $stepIndex = count($levels) - 1;
            }

            $newStatus = 'pending_step_' . $stepIndex;

            if ($oldStatus !== $newStatus) {
                $req->update(['status' => $newStatus]);
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

}
