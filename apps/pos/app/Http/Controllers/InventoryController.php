<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Services\DatabaseUlidHelper;

class InventoryController extends Controller
{
    /**
     * Mengambil daftar master produk global + stok & harga per cabang
     */
    public function index(Request $request): JsonResponse
    {
        $selectedOutletCode = $request->query('outlet', 'ALL');

        // 1. Ambil Semua Cabang Aktif
        $outlets = DB::select("SELECT HEX(id) AS id, code, name FROM outlets WHERE is_active = 1 ORDER BY code ASC");

        // 2. Ambil Master Produk
        $products = DB::select("
            SELECT 
                HEX(p.id) AS id,
                p.sku,
                p.barcode,
                p.image_url,
                p.name,
                p.brand,
                p.product_type,
                p.is_imei_tracked,
                IFNULL(c.name, 'Lainnya') AS category,
                p.unit,
                CAST(p.cost_price AS DOUBLE) AS cost_price,
                CAST(p.base_price AS DOUBLE) AS base_price,
                CAST(p.admin_fee AS DOUBLE) AS admin_fee,
                p.is_active
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.is_active = 1
            ORDER BY p.product_type ASC, p.sku ASC
        ");

        // 3. Ambil data persediaan stok per outlet
        $invRows = DB::select("
            SELECT 
                HEX(inv.product_id) AS product_id,
                HEX(inv.outlet_id) AS outlet_id,
                o.code AS outlet_code,
                o.name AS outlet_name,
                CAST(inv.current_stock AS DOUBLE) AS current_stock,
                CAST(inv.minimum_stock_alert AS DOUBLE) AS min_stock
            FROM inventories inv
            JOIN outlets o ON o.id = inv.outlet_id
            WHERE o.is_active = 1
        ");

        $stockMap = [];
        foreach ($invRows as $row) {
            $stockMap[$row->product_id][$row->outlet_code] = [
                'stock' => (float) $row->current_stock,
                'min' => (float) $row->min_stock,
                'outlet_name' => $row->outlet_name
            ];
        }

        // Gabungkan data stok ke masing-masing produk
        foreach ($products as &$p) {
            $p->branch_stocks = $stockMap[$p->id] ?? [];
            $totalStock = 0;
            if (isset($stockMap[$p->id])) {
                foreach ($stockMap[$p->id] as $st) {
                    $totalStock += $st['stock'];
                }
            }
            $p->total_global_stock = $totalStock;

            // Jika outlet spesifik dipilih, sematkan stok outlet tersebut
            if ($selectedOutletCode !== 'ALL' && isset($stockMap[$p->id][$selectedOutletCode])) {
                $p->current_outlet_stock = $stockMap[$p->id][$selectedOutletCode]['stock'];
            } else {
                $p->current_outlet_stock = $totalStock;
            }
        }

        $categories = DB::select("SELECT HEX(id) AS id, name, code, type FROM categories WHERE is_active = 1 ORDER BY name ASC");

        return response()->json([
            'success' => true,
            'outlets' => $outlets,
            'data' => $products,
            'categories' => $categories
        ]);
    }

    /**
     * Menyimpan produk baru atau memperbarui (Edit) produk master konter HP
     */
    public function store(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $sku = trim($request->input('sku'));
        $barcode = trim($request->input('barcode'));
        $imageUrl = trim($request->input('image_url', ''));
        $name = trim($request->input('name'));
        $brand = $request->input('brand', 'Universal');
        $categoryName = $request->input('category');
        $productType = $request->input('product_type', 'ACCESSORY');
        $isImei = $request->input('is_imei_tracked', false) ? 1 : 0;
        $unit = $request->input('unit', 'PCS');
        $costPrice = (float) $request->input('cost_price', 0);
        $basePrice = (float) $request->input('base_price', 0);
        $adminFee = (float) $request->input('admin_fee', 0);
        $initialStock = (float) $request->input('initial_stock', 30);

        // Resolve Category
        $cat = DB::selectOne("SELECT id FROM categories WHERE name = ? LIMIT 1", [$categoryName]);
        $catId = $cat ? $cat->id : null;

        if (!empty($id)) {
            // Update Master Global
            DB::update("
                UPDATE products 
                SET sku = ?, barcode = ?, image_url = ?, name = ?, brand = ?, category_id = ?, product_type = ?, is_imei_tracked = ?, unit = ?, cost_price = ?, base_price = ?, admin_fee = ?, updated_at = NOW()
                WHERE id = UNHEX(?)
            ", [$sku, $barcode, $imageUrl, $name, $brand, $catId, $productType, $isImei, $unit, $costPrice, $basePrice, $adminFee, $id]);

            return response()->json([
                'success' => true,
                'message' => "Master produk $name ($sku) berhasil diperbarui di database global pos_konter."
            ]);
        }

        // Insert Master Global Baru
        $newProdId = DatabaseUlidHelper::formatToBin(uuid_create());
        DB::insert("
            INSERT INTO products (id, category_id, sku, barcode, image_url, name, brand, product_type, is_imei_tracked, unit, cost_price, base_price, admin_fee, is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
        ", [$newProdId, $catId, $sku, $barcode, $imageUrl, $name, $brand, $productType, $isImei, $unit, $costPrice, $basePrice, $adminFee]);

        // Otomatis Alokasikan Slot Stok ke Seluruh Cabang Aktif
        $outlets = DB::select("SELECT id FROM outlets WHERE is_active = 1");
        foreach ($outlets as $out) {
            $invId = DatabaseUlidHelper::formatToBin(uuid_create());
            DB::insert("
                INSERT INTO inventories (id, outlet_id, product_id, current_stock, minimum_stock_alert, updated_at)
                VALUES (?, ?, ?, ?, 5, NOW())
                ON DUPLICATE KEY UPDATE current_stock = current_stock
            ", [$invId, $out->id, $newProdId, $initialStock]);
        }

        return response()->json([
            'success' => true,
            'message' => "Master produk $name ($sku) berhasil ditambahkan ke katalog global pos_konter & terdistribusi ke seluruh cabang!"
        ]);
    }

    /**
     * Upload file gambar produk dari perangkat lokal (Komputer/HP)
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:5120', // Maks 5MB
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'prod_' . date('Ymd_His') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            
            // Simpan langsung ke public/uploads/products
            $destinationPath = public_path('uploads/products');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            
            $file->move($destinationPath, $filename);
            $fullUrl = url('uploads/products/' . $filename);

            return response()->json([
                'success' => true,
                'image_url' => $fullUrl,
                'message' => 'Gambar produk berhasil diunggah ke server lokal!'
            ]);
        }

        return response()->json(['success' => false, 'message' => 'File gambar tidak ditemukan.'], 400);
    }
}
