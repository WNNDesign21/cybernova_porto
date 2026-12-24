<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OutletController extends Controller
{
    /**
     * Mengambil daftar cabang outlet dari database pos_konter
     */
    public function index(): JsonResponse
    {
        $outlets = DB::select("
            SELECT 
                HEX(id) as id,
                code,
                name,
                address,
                phone,
                '58mm' as printer_format,
                is_active
            FROM outlets
            ORDER BY code ASC
        ");

        return response()->json([
            'success' => true,
            'data' => $outlets
        ]);
    }

    /**
     * Menyimpan / update cabang outlet
     */
    public function store(Request $request): JsonResponse
    {
        $code = trim($request->input('code', ''));
        $name = trim($request->input('name', ''));
        $address = trim($request->input('address', ''));
        $phone = trim($request->input('phone', ''));

        if (!$code || !$name) {
            return response()->json(['success' => false, 'message' => 'Kode dan Nama cabang wajib diisi.'], 422);
        }

        $existing = DB::select("SELECT id FROM outlets WHERE code = ? LIMIT 1", [$code]);
        if (!empty($existing)) {
            DB::update("
                UPDATE outlets 
                SET name = ?, address = ?, phone = ?, updated_at = NOW() 
                WHERE code = ?
            ", [$name, $address, $phone, $code]);
        } else {
            DB::insert("
                INSERT INTO outlets (id, code, name, address, phone, is_active, created_at, updated_at)
                VALUES (UNHEX(REPLACE(UUID(), '-', '')), ?, ?, ?, ?, 1, NOW(), NOW())
            ", [$code, $name, $address, $phone]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data cabang outlet berhasil disimpan ke database pos_konter!'
        ]);
    }
}
