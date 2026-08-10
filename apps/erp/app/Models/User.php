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
