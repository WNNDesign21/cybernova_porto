<?php

namespace App\Services;

use App\Models\AssetPermission;
use Illuminate\Support\Facades\Auth;

class AssetPermissionService
{
    protected static ?AssetPermission $cached = null;

    public static function get(): ?AssetPermission
    {
        if (static::$cached) return static::$cached;

        $user = Auth::user();
        if (!$user) return null;

        // Prioritas 1: Owner selalu dapat akses penuh
        if ($user->isOwner()) {
            $perm = AssetPermission::where('position_name', 'Owner')->first();
            if (!$perm) {
                // Buat otomatis jika belum ada
                $perm = AssetPermission::create([
                    'position_name' => 'Owner',
                    'can_view_all' => true, 'can_view_own' => true, 'can_create' => true,
                    'can_edit' => true, 'can_assign' => true, 'can_return' => true,
                    'can_retire' => true, 'can_manage_categories' => true,
                    'can_manage_permissions' => true, 'can_print_qr' => true, 'can_export' => true,
                ]);
            }
            static::$cached = $perm;
            return $perm;
        }

        // Prioritas 2: Coba dari kolom role user (normalized)
        $role = $user->role ?? null;

        // Normalisasi role: "DEP SALES MANAGER AREA" -> coba beberapa kemungkinan
        $candidates = [];
        if ($role) {
            $candidates[] = $role; // exact
            $candidates[] = ucwords(strtolower($role)); // title case
            // Map known role patterns ke nama jabatan
            if (str_contains(strtolower($role), 'sales manager') || str_contains(strtolower($role), 'manager sales')) {
                $candidates[] = 'Manager Sales';
            }
            if (str_contains(strtolower($role), 'payment') || str_contains(strtolower($role), 'admin')) {
                $candidates[] = 'Payment';
            }
            if (str_contains(strtolower($role), 'direktur') || str_contains(strtolower($role), 'director')) {
                $candidates[] = 'Direktur';
            }
        }

        // Prioritas 3: Dari jabatan di tabel positions via employee
        $posName = $user->employee?->position?->name ?? null;
        if ($posName) {
            $candidates[] = $posName;
        }

        // Cari match dari candidates
        foreach ($candidates as $candidate) {
            $perm = AssetPermission::whereRaw('LOWER(position_name) = ?', [strtolower($candidate)])->first();
            if ($perm) {
                static::$cached = $perm;
                return $perm;
            }
        }

        // Fallback: jika tidak ada match, beri akses view_own saja (karyawan biasa)
        $perm = AssetPermission::where('position_name', 'Sales')->first();
        if (!$perm) {
            $perm = AssetPermission::orderBy('id', 'desc')->where('can_view_own', true)->first();
        }

        static::$cached = $perm;
        return $perm;
    }

    public static function can(string $permission): bool
    {
        $perm = static::get();
        if (!$perm) return false;
        return (bool) ($perm->{$permission} ?? false);
    }

    public static function canAccess(): bool
    {
        return static::can('can_view_own') || static::can('can_view_all');
    }

    public static function getAccessibleAssetsQuery()
    {
        $perm = static::get();
        $query = \App\Models\Asset::with(['category', 'assignments' => fn($q) => $q->active()->with('employee.user')]);

        if (!$perm || !$perm->can_view_all) {
            // Hanya aset yang dipegang oleh user sendiri
            $employeeId = Auth::user()?->employee?->id;
            if ($employeeId) {
                $query->whereHas('assignments', fn($q) => $q->active()->where('employee_id', $employeeId));
            } else {
                $query->whereRaw('1=0'); // tidak ada akses
            }
        }

        return $query;
    }

    public static function reset(): void
    {
        static::$cached = null;
    }
}
