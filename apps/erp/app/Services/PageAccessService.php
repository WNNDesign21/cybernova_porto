<?php

namespace App\Services;

use App\Models\PageAccessConfig;
use App\Models\User;

class PageAccessService
{
    /**
     * Memeriksa apakah user dapat mengakses tab tertentu pada suatu halaman.
     * Owner & Direktur selalu 100% bypass full access.
     */
    public static function canAccessTab(User $user, string $pageKey, string $tabKey): bool
    {
        if ($user->isOwner() || strtolower($user->role ?? '') === 'dep direktur' || strtolower($user->role ?? '') === 'direktur') {
            return true;
        }

        $config = self::getMatchingConfig($user, $pageKey);
        if (!$config) {
            return true; // Default fallback jika belum ada pembatasan
        }

        $allowedTabs = $config->allowed_tabs ?: [];
        return in_array($tabKey, $allowedTabs, true);
    }

    /**
     * Memeriksa apakah user dapat mengkesekusi aksi / tombol tertentu pada halaman.
     */
    public static function canAccessAction(User $user, string $pageKey, string $actionKey): bool
    {
        if ($user->isOwner() || strtolower($user->role ?? '') === 'dep direktur' || strtolower($user->role ?? '') === 'direktur') {
            return true;
        }

        $config = self::getMatchingConfig($user, $pageKey);
        if (!$config) {
            return true; // Default fallback
        }

        $allowedActions = $config->allowed_actions ?: [];
        return in_array($actionKey, $allowedActions, true);
    }

    /**
     * Ambil konfigurasi terdekat yang cocok untuk user (Prioritas: Specific Employee > Position > Department).
     */
    public static function getMatchingConfig(User $user, string $pageKey): ?PageAccessConfig
    {
        $employee = $user->employee;
        $empId = $employee ? (string)$employee->id : null;
        $posId = $employee && $employee->position_id ? (string)$employee->position_id : null;
        $deptId = $employee && $employee->position && $employee->position->department_id ? (string)$employee->position->department_id : null;

        $configs = PageAccessConfig::where('page_key', $pageKey)->where('is_active', true)->get();

        // 1. Cek User/Employee Override
        if ($empId) {
            $empConfig = $configs->first(fn($c) => $c->target_type === 'employees' && in_array($empId, array_map('strval', $c->target_ids ?? []), true));
            if ($empConfig) return $empConfig;
        }

        // 2. Cek Position Match
        if ($posId) {
            $posConfig = $configs->first(fn($c) => $c->target_type === 'positions' && in_array($posId, array_map('strval', $c->target_ids ?? []), true));
            if ($posConfig) return $posConfig;
        }

        // 3. Cek Department Match
        if ($deptId) {
            $deptConfig = $configs->first(fn($c) => $c->target_type === 'departments' && in_array($deptId, array_map('strval', $c->target_ids ?? []), true));
            if ($deptConfig) return $deptConfig;
        }

        return null;
    }
}
