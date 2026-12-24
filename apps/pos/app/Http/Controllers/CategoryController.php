<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Services\DatabaseUlidHelper;

class CategoryController extends Controller
{
    /**
     * Mengambil daftar seluruh kategori produk dari tabel `categories`
     */
    public function index(): JsonResponse
    {
        $categories = DB::select("
            SELECT 
                HEX(c.id) AS hex_id,
                BIN_TO_UUID(c.id) AS id,
                c.code,
                c.name,
                c.type,
                c.custom_fields_schema,
                c.is_active,
                DATE_FORMAT(c.created_at, '%Y-%m-%d %H:%i:%s') AS created_at,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total_products
            FROM categories c
            ORDER BY c.type ASC, c.name ASC
        ");

        // Decode custom_fields_schema ke JSON Array agar mudah dikonsumsi frontend
        foreach ($categories as &$cat) {
            if (is_string($cat->custom_fields_schema)) {
                $cat->custom_fields_schema = json_decode($cat->custom_fields_schema, true) ?: [];
            } elseif (is_null($cat->custom_fields_schema)) {
                $cat->custom_fields_schema = [];
            }
        }

        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    /**
     * Menambah atau memperbarui (Edit) master kategori produk
     */
    public function store(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $code = strtoupper(trim($request->input('code', '')));
        $name = trim($request->input('name', ''));
        $type = $request->input('type', 'PHYSICAL');
        $isActive = $request->input('is_active', 1) ? 1 : 0;
        $customFieldsSchema = $request->input('custom_fields_schema', []);

        if (empty($code) || empty($name)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode kategori dan nama kategori wajib diisi.'
            ], 422);
        }

        // Validasi tipe kategori
        $allowedTypes = ['PHYSICAL', 'DIGITAL_PPOB', 'FINANCIAL_SERVICE'];
        if (!in_array($type, $allowedTypes)) {
            $type = 'PHYSICAL';
        }

        $schemaJson = json_encode($customFieldsSchema);

        if (!empty($id)) {
            // Update Kategori
            $catBin = DatabaseUlidHelper::formatToBin($id);

            // Cek duplikasi kode selain kategori ini
            $existing = DB::selectOne("
                SELECT id FROM categories WHERE code = ? AND id != ? LIMIT 1
            ", [$code, $catBin]);

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => "Kode kategori '{$code}' sudah digunakan oleh kategori lain."
                ], 422);
            }

            DB::update("
                UPDATE categories
                SET code = ?, name = ?, type = ?, custom_fields_schema = ?, is_active = ?
                WHERE id = ?
            ", [$code, $name, $type, $schemaJson, $isActive, $catBin]);

            return response()->json([
                'success' => true,
                'message' => "Kategori '{$name}' berhasil diperbarui."
            ]);
        } else {
            // Insert Kategori Baru
            $existing = DB::selectOne("
                SELECT id FROM categories WHERE code = ? LIMIT 1
            ", [$code]);

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => "Kode kategori '{$code}' sudah terdaftar dalam sistem."
                ], 422);
            }

            $catIdBin = DatabaseUlidHelper::formatToBin(uuid_create());

            DB::insert("
                INSERT INTO categories (id, code, name, type, custom_fields_schema, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ", [$catIdBin, $code, $name, $type, $schemaJson, $isActive]);

            return response()->json([
                'success' => true,
                'message' => "Kategori baru '{$name}' berhasil ditambahkan ke database pos_konter."
            ]);
        }
    }

    /**
     * Menghapus kategori produk (Safe Delete dengan validasi referensi relasi)
     */
    public function destroy(string $id): JsonResponse
    {
        if (empty($id)) {
            return response()->json(['success' => false, 'message' => 'ID kategori tidak valid.'], 422);
        }

        $catBin = DatabaseUlidHelper::formatToBin($id);

        $category = DB::selectOne("SELECT name, code FROM categories WHERE id = ? LIMIT 1", [$catBin]);
        if (!$category) {
            return response()->json(['success' => false, 'message' => 'Kategori tidak ditemukan.'], 404);
        }

        // Cek keterkaitan dengan produk
        $productCount = DB::selectOne("SELECT COUNT(*) AS total FROM products WHERE category_id = ?", [$catBin]);
        if ($productCount && $productCount->total > 0) {
            // Unlink atau tolak hapus langsung untuk menjaga integritas data
            DB::update("UPDATE products SET category_id = NULL WHERE category_id = ?", [$catBin]);
        }

        DB::delete("DELETE FROM categories WHERE id = ?", [$catBin]);

        return response()->json([
            'success' => true,
            'message' => "Kategori '{$category->name}' ({$category->code}) berhasil dihapus."
        ]);
    }
}
