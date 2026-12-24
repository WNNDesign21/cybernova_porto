<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Services\DatabaseUlidHelper;

class UsersController extends Controller
{
    /**
     * Mengambil daftar user dari tabel MySQL `users` & `user_outlet_access`
     */
    public function index(): JsonResponse
    {
        $users = DB::select("
            SELECT 
                BIN_TO_UUID(u.id) AS id,
                u.full_name AS name,
                u.username,
                u.role,
                u.is_active,
                IFNULL(GROUP_CONCAT(o.name SEPARATOR ', '), 'Semua Outlet (HQ Access)') AS outlet,
                IFNULL(GROUP_CONCAT(o.code SEPARATOR ','), 'ALL') AS outlet_codes
            FROM users u
            LEFT JOIN user_outlet_access uoa ON uoa.user_id = u.id
            LEFT JOIN outlets o ON o.id = uoa.outlet_id
            GROUP BY u.id, u.full_name, u.username, u.role, u.is_active, u.created_at
            ORDER BY u.created_at ASC
        ");

        $outlets = DB::select("SELECT BIN_TO_UUID(id) AS id, code, name FROM outlets WHERE is_active = 1 ORDER BY name ASC");

        return response()->json([
            'success' => true,
            'data' => $users,
            'outlets' => $outlets
        ]);
    }

    /**
     * Menyimpan data user baru atau memperbarui (Edit) data user yang ada
     */
    public function store(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $username = trim($request->input('username'));
        $name = trim($request->input('name'));
        $role = $request->input('role', 'CASHIER');
        $outletCode = $request->input('outlet_code', 'ALL');

        // Jika ada ID -> UPDATE (Edit Pengguna)
        if (!empty($id)) {
            $userBin = DatabaseUlidHelper::formatToBin($id);

            DB::update("
                UPDATE users 
                SET full_name = ?, username = ?, role = ?
                WHERE id = ?
            ", [$name, $username, $role, $userBin]);

            // Refresh hak akses outlet
            DB::delete("DELETE FROM user_outlet_access WHERE user_id = ?", [$userBin]);

            if ($outletCode === 'ALL' || $role === 'SUPER_ADMIN_MASTER') {
                $allOutlets = DB::select("SELECT id FROM outlets WHERE is_active = 1");
                foreach ($allOutlets as $out) {
                    DB::insert("
                        INSERT INTO user_outlet_access (id, user_id, outlet_id, is_primary)
                        VALUES (UUID_TO_BIN(UUID(), 1), ?, ?, 1)
                    ", [$userBin, $out->id]);
                }
            } else {
                $targetOutlet = DB::selectOne("SELECT id FROM outlets WHERE code = ? LIMIT 1", [$outletCode]);
                if ($targetOutlet) {
                    DB::insert("
                        INSERT INTO user_outlet_access (id, user_id, outlet_id, is_primary)
                        VALUES (UUID_TO_BIN(UUID(), 1), ?, ?, 0)
                    ", [$userBin, $targetOutlet->id]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Data pengguna ' . $name . ' berhasil diperbarui di database pos_konter.'
            ]);
        }

        // Jika tidak ada ID -> INSERT (Tambah Pengguna Baru)
        $userIdBin = DatabaseUlidHelper::formatToBin(uuid_create());

        DB::insert("
            INSERT INTO users (id, username, password_hash, full_name, role, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ", [
            $userIdBin,
            $username,
            password_hash('password123', PASSWORD_BCRYPT),
            $name,
            $role
        ]);

        if ($outletCode === 'ALL' || $role === 'SUPER_ADMIN_MASTER') {
            $allOutlets = DB::select("SELECT id FROM outlets WHERE is_active = 1");
            foreach ($allOutlets as $out) {
                DB::insert("
                    INSERT INTO user_outlet_access (id, user_id, outlet_id, is_primary)
                    VALUES (UUID_TO_BIN(UUID(), 1), ?, ?, 1)
                ", [$userIdBin, $out->id]);
            }
        } else {
            $targetOutlet = DB::selectOne("SELECT id FROM outlets WHERE code = ? LIMIT 1", [$outletCode]);
            if ($targetOutlet) {
                DB::insert("
                    INSERT INTO user_outlet_access (id, user_id, outlet_id, is_primary)
                    VALUES (UUID_TO_BIN(UUID(), 1), ?, ?, 0)
                ", [$userIdBin, $targetOutlet->id]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengguna ' . $name . ' berhasil didaftarkan ke cabang target pada database pos_konter.'
        ]);
    }
}
