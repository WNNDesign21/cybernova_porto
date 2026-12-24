<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RbacController extends Controller
{
    /**
     * Mengambil Master Roles, Master Permissions, dan Matrix Penugasan
     */
    public function getMatrix(Request $request): JsonResponse
    {
        $requesterRole = $request->header('X-User-Role', $request->query('role', ''));
        if ($requesterRole === 'CASHIER' || ($requesterRole && $requesterRole !== 'SUPER_ADMIN_MASTER')) {
            return response()->json([
                'success' => false,
                'unauthorized' => true,
                'message' => 'AKSES DITOLAK (403 FORBIDDEN): Peran ini tidak diizinkan membuka konfigurasi RBAC!'
            ], 403);
        }
        // 1. Ambil Semua Roles
        $roles = DB::select("
            SELECT 
                HEX(id) as id,
                role_code,
                role_name,
                description,
                is_system_reserved,
                is_active
            FROM rbac_roles
            ORDER BY is_system_reserved DESC, role_name ASC
        ");

        // 2. Ambil Semua Permissions dikelompokkan berdasarkan module_group
        $permissions = DB::select("
            SELECT 
                HEX(id) as id,
                module_group,
                permission_key,
                permission_name,
                description
            FROM rbac_permissions
            ORDER BY module_group ASC, permission_key ASC
        ");

        // 3. Ambil Matrix Relasi Role-Permission
        $matrixRaw = DB::select("
            SELECT 
                HEX(role_id) as role_id,
                HEX(permission_id) as permission_id,
                can_create,
                can_read,
                can_update,
                can_delete
            FROM rbac_role_permissions
        ");

        $matrix = [];
        foreach ($matrixRaw as $row) {
            $matrix[$row->role_id][$row->permission_id] = [
                'can_create' => (bool) $row->can_create,
                'can_read' => (bool) $row->can_read,
                'can_update' => (bool) $row->can_update,
                'can_delete' => (bool) $row->can_delete,
            ];
        }

        // 4. Hitung Jumlah User per Role
        $userCounts = DB::select("
            SELECT role as role_code, COUNT(*) as count 
            FROM users 
            GROUP BY role
        ");
        $countsMap = [];
        foreach ($userCounts as $uc) {
            $countsMap[$uc->role_code] = (int) $uc->count;
        }

        foreach ($roles as &$r) {
            $r->user_count = $countsMap[$r->role_code] ?? 0;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'roles' => $roles,
                'permissions' => $permissions,
                'matrix' => $matrix
            ]
        ]);
    }

    /**
     * Simpan / Buat Role Kustom Baru Bebas Tanpa Ketergantungan IT
     */
    public function saveRole(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $code = strtoupper(trim($request->input('role_code', '')));
        $name = trim($request->input('role_name', ''));
        $description = trim($request->input('description', ''));

        if (!$code || !$name) {
            return response()->json(['success' => false, 'message' => 'Kode dan Nama Peran (Role) wajib diisi.'], 422);
        }

        if ($id) {
            DB::update("
                UPDATE rbac_roles 
                SET role_name = ?, description = ?, updated_at = NOW() 
                WHERE id = UNHEX(?)
            ", [$name, $description, $id]);
        } else {
            DB::insert("
                INSERT INTO rbac_roles (id, role_code, role_name, description, is_system_reserved, is_active, created_at, updated_at)
                VALUES (UNHEX(REPLACE(UUID(), '-', '')), ?, ?, ?, 0, 1, NOW(), NOW())
            ", [$code, $name, $description]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Role berhasil disimpan ke skema database!'
        ]);
    }

    /**
     * Simpan Perubahan Matrix Centang Wewenang Fitur
     */
    public function saveMatrix(Request $request): JsonResponse
    {
        $roleIdHex = $request->input('role_id');
        $permissionIdHex = $request->input('permission_id');
        $action = $request->input('action', 'can_read'); // can_read, can_create, can_update, can_delete
        $value = (bool) $request->input('value');

        if (!$roleIdHex || !$permissionIdHex) {
            return response()->json(['success' => false, 'message' => 'Parameter tidak valid.'], 422);
        }

        $existing = DB::selectOne("
            SELECT id FROM rbac_role_permissions 
            WHERE role_id = UNHEX(?) AND permission_id = UNHEX(?)
        ", [$roleIdHex, $permissionIdHex]);

        if ($existing) {
            DB::update("
                UPDATE rbac_role_permissions 
                SET `$action` = ? 
                WHERE role_id = UNHEX(?) AND permission_id = UNHEX(?)
            ", [$value ? 1 : 0, $roleIdHex, $permissionIdHex]);
        } else {
            $c = ($action === 'can_create' && $value) ? 1 : 0;
            $r = ($action === 'can_read' && $value) ? 1 : 1;
            $u = ($action === 'can_update' && $value) ? 1 : 0;
            $d = ($action === 'can_delete' && $value) ? 1 : 0;

            DB::insert("
                INSERT INTO rbac_role_permissions (id, role_id, permission_id, can_create, can_read, can_update, can_delete, created_at)
                VALUES (UNHEX(REPLACE(UUID(), '-', '')), UNHEX(?), UNHEX(?), ?, ?, ?, ?, NOW())
            ", [$roleIdHex, $permissionIdHex, $c, $r, $u, $d]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Matriks hak akses berhasil diperbarui secara instan!'
        ]);
    }

    /**
     * Hapus Role Kustom
     */
    public function deleteRole(string $idHex): JsonResponse
    {
        $role = DB::selectOne("SELECT is_system_reserved FROM rbac_roles WHERE id = UNHEX(?)", [$idHex]);
        if (!$role) {
            return response()->json(['success' => false, 'message' => 'Role tidak ditemukan.'], 404);
        }
        if ($role->is_system_reserved) {
            return response()->json(['success' => false, 'message' => 'Role bawaan sistem tidak boleh dihapus.'], 403);
        }

        DB::delete("DELETE FROM rbac_roles WHERE id = UNHEX(?)", [$idHex]);

        return response()->json([
            'success' => true,
            'message' => 'Role kustom berhasil dihapus dari sistem.'
        ]);
    }

    /**
     * Mengambil daftar wewenang aktif pengguna saat ini berdasarkan role_code
     */
    public function getUserPermissions(Request $request): JsonResponse
    {
        $roleCode = $request->query('role', 'CASHIER');

        $perms = DB::select("
            SELECT 
                rp.permission_key,
                rrp.can_read,
                rrp.can_create,
                rrp.can_update,
                rrp.can_delete
            FROM rbac_roles r
            JOIN rbac_role_permissions rrp ON rrp.role_id = r.id
            JOIN rbac_permissions rp ON rp.id = rrp.permission_id
            WHERE r.role_code = ? AND rrp.can_read = 1
        ", [$roleCode]);

        $allowedKeys = array_column($perms, 'permission_key');

        return response()->json([
            'success' => true,
            'role' => $roleCode,
            'permissions' => $allowedKeys
        ]);
    }
}
