<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'profile_photo_path',
        'face_descriptor',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isManager(): bool
    {
        if ($this->isOwner()) return false;
        
        $employee = $this->employee;
        if (!$employee || !$employee->position) return false;

        $title = strtolower($employee->position->title);
        return str_contains($title, 'manager') || str_contains($title, 'kepala toko') || str_contains($title, 'direktur');
    }

    public function isSalesManager(): bool
    {
        if ($this->isOwner()) return false;

        $employee = $this->employee;
        if (!$employee || !$employee->position) return false;

        $title = strtolower($employee->position->title);
        return str_contains($title, 'sales manager') || str_contains($title, 'manager sales');
    }

    public function isHrdOrSalesManagerOrOwner(): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        if ($this->isSalesManager()) {
            return true;
        }

        if ($this->role === 'DEP HRD') {
            return true;
        }

        $employee = $this->employee;
        if ($employee && $employee->position) {
            $title = strtolower($employee->position->title);
            if (str_contains($title, 'hrd')) {
                return true;
            }
            $dept = $employee->position->department;
            if ($dept && (str_contains(strtolower($dept->name), 'hrd') || $dept->name === 'DEP HRD')) {
                return true;
            }
        }

        return false;
    }

    public function isStaff(): bool
    {
        return !$this->isOwner() && !$this->isManager();
    }

    public function isAdminSaldo(): bool
    {
        if ($this->isOwner()) return false;

        $employee = $this->employee;
        if (!$employee || !$employee->position) return false;

        $title = strtolower($employee->position->title);
        return str_contains($title, 'admin saldo');
    }

    public function hasPageAction(string $menuKey, string $action): bool
    {
        // 1. Owner selalu bypass full access
        if ($this->isOwner()) {
            return true;
        }

        // Mapping action ke requiredLevel permission global
        $actionLevels = [
            'view' => 'view',
            'create' => 'edit',
            'edit' => 'edit',
            'delete' => 'full'
        ];
        $requiredLevel = $actionLevels[$action] ?? 'view';

        // Langsung panggil hasAccess global untuk menjamin konsistensi 100% bolak-balik
        return $this->hasAccess($menuKey, $requiredLevel);
    }

    public function hasAccess(string $menuKey, string $requiredLevel = 'view'): bool
    {
        if ($this->isOwner() || strtolower($this->role ?? '') === 'dep direktur' || strtolower($this->role ?? '') === 'direktur') {
            return true;
        }

        // Halaman Saldo & Pengajuan Cuti Saya (employee/leave) dapat diakses oleh SEMUA USER tanpa terkecuali
        if (in_array($menuKey, ['my_leave', 'employee_leave_view', 'my_attendance_leave', 'leave'], true)) {
            return true;
        }

        if ($menuKey === 'security_monitoring') {
            return $this->isOwner() || strtolower($this->role ?? '') === 'dep direktur' || strtolower($this->role ?? '') === 'direktur';
        }

        // Auto-Permission Matrix untuk Persetujuan & Manajemen Cuti berbasis PageAccessConfig
        if (in_array($menuKey, ['manager_leave_approve', 'mgmt_leave_overview', 'mgmt_leave_settings'], true)) {
            $config = \App\Services\PageAccessService::getMatchingConfig($this, 'owner_leave');
            if ($config && !empty($config->allowed_tabs)) {
                return true; // Izinkan tampil di sidebar jika ada konfigurasi tab aktif untuk user/jabatan ini
            }
            if ($menuKey === 'manager_leave_approve') {
                return app(\App\Services\LeaveSettingService::class)->hasApprovalAccess($this);
            }
        }

        // Auto-Permission untuk Inbox Validasi CS Kunjungan Sales (Akses CS & Pengganti CS Cuti)
        if ($menuKey === 'cs_sales_visit') {
            if ($this->role === 'cs' || ($this->employee && str_contains(strtolower($this->employee->position?->title ?? ''), 'customer service'))) {
                return true;
            }
            $posId = $this->employee?->position_id;
            return \App\Models\ApprovalFlow::where('module', 'sales_visit')
                ->where('is_active', true)
                ->where(function($q) use ($posId) {
                    $q->where('cs_delegate_user_id', $this->id);
                    if ($posId) {
                        $q->orWhere('cs_delegate_position_id', $posId);
                    }
                })->exists();
        }

        // UNIVERSAL APPROVAL PERMISSION CONTROL (approvals_attendance, approvals_mutation, approvals_expense, dll)
        if (str_starts_with($menuKey, 'approvals_')) {
            if ($this->isOwner() || strtolower($this->role ?? '') === 'dep direktur' || strtolower($this->role ?? '') === 'direktur') {
                return true;
            }

            // 1. PRIORITAS UTAMA: Cek Settingan Eksplisit dari System Access (/owner/system-access) pada tabel permissions
            $permission = \App\Models\Permission::where('menu_key', $menuKey)->first();
            if ($permission) {
                // User Specific Override
                $allowedUsers = $permission->allowed_users ?: [];
                if (isset($allowedUsers[$this->id])) {
                    if ($allowedUsers[$this->id] === 'none') {
                        return false; // Wajib tolak jika izin dicabut khusus user ini
                    }
                    if (in_array($allowedUsers[$this->id], ['view', 'edit', 'full'], true)) {
                        return true;
                    }
                }

                // Position Specific Override
                $employee = $this->employee;
                if ($employee && $employee->position_id) {
                    $allowedPositions = $permission->allowed_positions ?: [];
                    $posIdStr = (string) $employee->position_id;
                    $posIdInt = (int) $employee->position_id;

                    $userAccessLevel = null;
                    if (array_key_exists($posIdStr, $allowedPositions)) {
                        $userAccessLevel = $allowedPositions[$posIdStr];
                    } elseif (array_key_exists($posIdInt, $allowedPositions)) {
                        $userAccessLevel = $allowedPositions[$posIdInt];
                    }

                    if ($userAccessLevel !== null) {
                        if ($userAccessLevel === 'none') {
                            return false; // Wajib tolak jika izin dicabut khusus Jabatan ini (misal Manager Sales / HRD)
                        }
                        if (in_array($userAccessLevel, ['view', 'edit', 'full'], true)) {
                            return true;
                        }
                    }
                }
            }

            // 2. CEK AUTO-PERMISSION KHUSUS ABSENSI (ApprovalWorkflow - position / user ID)
            if ($menuKey === 'approvals_attendance') {
                $posId = $this->employee?->position_id;
                $isWorkflowApprover = \App\Models\ApprovalWorkflow::where(function ($q) use ($posId) {
                    if ($posId) {
                        $q->where('approver_position_id', $posId);
                    }
                    if ($this->id) {
                        $q->orWhere('approver_user_id', $this->id);
                    }
                })->exists();

                if ($isWorkflowApprover) {
                    return true;
                }
            }

            // 3. CEK AUTO-PERMISSION KHUSUS MUTASI (MutationApprovalStep)
            if ($menuKey === 'approvals_mutation') {
                $posId = $this->employee?->position_id;
                $isMutationApprover = \App\Models\MutationApprovalStep::whereHas('flow', fn($f) => $f->where('is_active', true))
                    ->where(function($q) use ($posId) {
                        if ($posId) {
                            $q->where('approver_position_id', $posId);
                        }
                        if ($this->role === 'manager' || str_contains(strtolower($this->role ?? ''), 'manager')) {
                            $q->orWhere('approver_role', 'manager');
                        }
                    })->exists();

                if ($isMutationApprover) {
                    return true;
                }
            }

            // 4. CEK AUTO-PERMISSION ENGINE UNIVERSAL (ApprovalFlowStep Approver & Step Delegates)
            $modName = str_replace('approvals_', '', $menuKey);
            $posId   = $this->employee?->position_id;
            
            // Check Step Approver or Step Delegate
            $isFlowStepApproverOrDelegate = \App\Models\ApprovalFlowStep::whereHas('flow', fn($f) => $f->where('is_active', true)->where('module', $modName))
                ->where(function($q) use ($posId) {
                    // Direct approver
                    $q->where('approver_user_id', $this->id);
                    if ($posId) {
                        $q->orWhere('approver_position_id', $posId);
                    }
                    // Step delegate
                    $q->orWhere('delegate_user_id', $this->id);
                    if ($posId) {
                        $q->orWhere('delegate_position_id', $posId);
                    }
                })->exists();

            if ($isFlowStepApproverOrDelegate) {
                return true;
            }

            // Fallback Flow Delegations (backward compatibility)
            $isFlowDelegated = \App\Models\ApprovalFlow::where('is_active', true)
                ->where('module', $modName)
                ->where(function($q) use ($posId, $modName) {
                    if ($modName === 'sales_visit') {
                        $q->where('cs_delegate_user_id', $this->id);
                        if ($posId) {
                            $q->orWhere('cs_delegate_position_id', $posId);
                        }
                    }
                    if (in_array($modName, ['purchase', 'expense'])) {
                        $q->where('payment_delegate_user_id', $this->id);
                        if ($posId) {
                            $q->orWhere('payment_delegate_position_id', $posId);
                        }
                    }
                })->exists();

            if ($isFlowDelegated) {
                return true;
            }

            return false;
        }

        if ($menuKey === 'my_recruitment_request') {
            // Hanya tampil bagi user/jabatan yang terdaftar pada step alur approval recruitment
            if ($this->isOwner()) return true;
            $posId = $this->employee?->position_id;
            return \App\Models\ApprovalFlowStep::whereHas('flow', fn($f) => $f->where('is_active', true)->where('module', 'recruitment'))
                ->where(function($q) use ($posId) {
                    $q->where('approver_user_id', $this->id);
                    if ($posId) {
                        $q->orWhere('approver_position_id', $posId);
                    }
                })->exists();
        }

        if ($menuKey === 'my_purchase_request') {
            return true;
        }

        $permission = \App\Models\Permission::where('menu_key', $menuKey)->first();
        if (!$permission) {
            return false;
        }


        $levelWeights = [
            'none' => 0,
            'view' => 1,
            'edit' => 2,
            'full' => 3
        ];
        $reqWeight = $levelWeights[$requiredLevel] ?? 1;

        // 1. Prioritas Utama: Check User specific override (allowed_users)
        $allowedUsers = $permission->allowed_users ?: [];
        if (isset($allowedUsers[$this->id])) {
            $userAccessLevel = $allowedUsers[$this->id];
            if ($userAccessLevel === 'none') {
                return false;
            }
            $grantedWeight = $levelWeights[$userAccessLevel] ?? 0;
            return ($grantedWeight >= $reqWeight);
        }

        // 2. Fallback: Check Position default access (allowed_positions)
        $employee = $this->employee;
        if ($employee && $employee->position_id) {
            $allowedPositions = $permission->allowed_positions ?: [];
            $posIdStr = (string) $employee->position_id;
            $posIdInt = (int) $employee->position_id;

            $userAccessLevel = null;
            if (array_key_exists($posIdStr, $allowedPositions)) {
                $userAccessLevel = $allowedPositions[$posIdStr];
            } elseif (array_key_exists($posIdInt, $allowedPositions)) {
                $userAccessLevel = $allowedPositions[$posIdInt];
            }

            if ($userAccessLevel !== null) {
                if ($userAccessLevel === 'none') {
                    return false;
                }
                $grantedWeight = $levelWeights[$userAccessLevel] ?? 0;
                return ($grantedWeight >= $reqWeight);
            }
        }

        // Jika belum dikonfigurasi secara spesifik di Akses Sistem, menu ber-kategori 'self_service' diizinkan secara default
        if ($permission->category === 'self_service' && $reqWeight <= 1) {
            return true;
        }

        return false;
    }

    /**
     * Returns the performance data scope for this user.
     * Detects based on department name (more robust than position title).
     *
     * @return array ['is_restricted' => bool, 'outlet_id' => int|null]
     */
    public function getPerformanceScope(): array
    {
        if ($this->isOwner()) {
            return ['is_restricted' => false, 'outlet_id' => null];
        }

        $employee = $this->employee;
        if (!$employee) {
            return ['is_restricted' => false, 'outlet_id' => null];
        }

        // Load department name via position->department relation
        $deptName = strtoupper(trim($employee->position?->department?->name ?? ''));

        // Only these departments are restricted to their own outlet
        $restrictedDepts = ['DEP CREW STORE', 'DEP GUDANG', 'DEP KEBERSIHAN'];

        if (in_array($deptName, $restrictedDepts)) {
            return ['is_restricted' => true, 'outlet_id' => $employee->outlet_id];
        }

        return ['is_restricted' => false, 'outlet_id' => null];
    }
}
