<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Services\DatabaseUlidHelper;

class AuthController extends Controller
{
    /**
     * Otentikasi Asli: Memverifikasi username, password bcrypt, dan hak akses outlet ke database MySQL
     */
    public function login(Request $request): JsonResponse
    {
        $username = trim($request->input('username', ''));
        $password = trim($request->input('password', ''));
        $outletCode = trim($request->input('outlet', ''));

        // 1. Cari user di tabel `users`
        $user = DB::selectOne("
            SELECT 
                BIN_TO_UUID(id) AS ulid,
                username,
                password_hash,
                full_name,
                role,
                is_active
            FROM users
            WHERE username = ? AND is_active = 1
            LIMIT 1
        ", [$username]);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Username tidak terdaftar dalam sistem!'
            ], 401);
        }

        // 2. Verifikasi Hash Password Bcrypt
        if (!password_verify($password, $user->password_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Password yang Anda masukkan salah!'
            ], 401);
        }

        // 3. Verifikasi Hak Akses ke Outlet yang Dipilih
        $outlet = DB::selectOne("
            SELECT BIN_TO_UUID(id) AS outlet_id, code, name 
            FROM outlets 
            WHERE code = ? AND is_active = 1 
            LIMIT 1
        ", [$outletCode]);

        if (!$outlet) {
            return response()->json([
                'success' => false,
                'message' => 'Cabang outlet yang dipilih tidak valid atau tidak aktif!'
            ], 400);
        }

        if ($user->role !== 'SUPER_ADMIN_MASTER') {
            $hasAccess = DB::selectOne("
                SELECT uoa.id 
                FROM user_outlet_access uoa
                JOIN users u ON u.id = uoa.user_id
                JOIN outlets o ON o.id = uoa.outlet_id
                WHERE u.username = ? AND o.code = ?
                LIMIT 1
            ", [$username, $outletCode]);

            if (!$hasAccess) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk bertugas di ' . $outlet->name . '!'
                ], 403);
            }
        }

        // 4. Catat ke Audit Log MySQL
        try {
            DB::insert("
                INSERT INTO audit_logs (id, outlet_id, user_id, table_name, record_id, action, new_data_json, created_at)
                VALUES (UUID_TO_BIN(UUID(), 1), UUID_TO_BIN(?, 1), UUID_TO_BIN(?, 1), 'users', UUID_TO_BIN(?, 1), 'SECURITY_TRACE', JSON_OBJECT('event', 'LOGIN_SUCCESS', 'role', ?, 'outlet', ?), NOW())
            ", [$outlet->outlet_id, $user->ulid, $user->ulid, $user->role, $outlet->name]);
        } catch (\Throwable $e) {
            // Ignore audit log write failure
        }

        return response()->json([
            'success' => true,
            'message' => 'Otentikasi Berhasil! Selamat datang, ' . $user->full_name,
            'user' => [
                'ulid' => $user->ulid,
                'username' => $user->username,
                'name' => $user->full_name,
                'role' => $user->role,
                'outlet_code' => $outlet->code,
                'outlet_name' => $outlet->name,
            ]
        ]);
    }
}
