<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Services\DatabaseUlidHelper;

class PosDataController extends Controller
{
    /**
     * Mengambil daftar produk & layanan konter HP (Aksesoris, Gadget IMEI, Pulsa & PPOB, Tarik Tunai)
     */
    public function getProducts(Request $request): JsonResponse
    {
        $outletCode = $request->query('outlet', 'OUT-BDG-DGO');

        $products = DB::select("
            SELECT 
                HEX(p.id) AS id,
                p.sku,
                p.barcode,
                p.image_url,
                p.name,
                p.brand,
                p.provider_code,
                p.product_type,
                p.is_imei_tracked,
                IFNULL(c.name, 'Lainnya') AS category,
                c.custom_fields_schema,
                p.unit,
                CAST(p.cost_price AS DOUBLE) AS cost,
                CAST(p.base_price AS DOUBLE) AS price,
                CAST(p.admin_fee AS DOUBLE) AS admin_fee,
                IFNULL(inv.current_stock, 100) AS stock,
                IFNULL(inv.minimum_stock_alert, 2) AS min_stock
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN inventories inv ON inv.product_id = p.id 
                AND inv.outlet_id = (SELECT id FROM outlets WHERE code = ? LIMIT 1)
            WHERE p.is_active = 1
            ORDER BY p.product_type ASC, p.name ASC
        ", [$outletCode]);

        foreach ($products as &$prod) {
            if (is_string($prod->custom_fields_schema)) {
                $prod->custom_fields_schema = json_decode($prod->custom_fields_schema, true) ?: [];
            } elseif (is_null($prod->custom_fields_schema)) {
                $prod->custom_fields_schema = [];
            }
        }

        // Ambil data Saldo Kas & Rekening Bank Agen di outlet
        $financialBalances = DB::select("
            SELECT 
                account_type,
                account_name,
                account_number,
                CAST(current_balance AS DOUBLE) AS balance
            FROM financial_accounts
            WHERE outlet_id = (SELECT id FROM outlets WHERE code = ? LIMIT 1)
                AND is_active = 1
        ", [$outletCode]);

        // Fallback jika belum ada saldo terdaftar di outlet ini
        if (empty($financialBalances)) {
            $financialBalances = DB::select("
                SELECT 
                    account_type,
                    account_name,
                    account_number,
                    CAST(current_balance AS DOUBLE) AS balance
                FROM financial_accounts
                WHERE is_active = 1
                LIMIT 4
            ");
        }

        return response()->json([
            'success' => true,
            'data' => $products,
            'balances' => $financialBalances
        ]);
    }

    /**
     * Mengambil daftar seluruh transaksi / nota penjualan POS konter
     */
    public function getOrders(Request $request): JsonResponse
    {
        $userRole = $request->query('role', 'SUPER_ADMIN_MASTER');
        $userOutlet = $request->query('outlet', '');

        $sql = "
            SELECT 
                HEX(po.id) AS id,
                po.invoice_number AS invoice,
                DATE_FORMAT(po.created_at, '%Y-%m-%d %H:%i:%s') AS time,
                o.name AS outlet,
                o.code AS outlet_code,
                u.full_name AS cashier,
                po.order_type,
                po.customer_phone,
                po.customer_name,
                pp.payment_method,
                CAST(po.subtotal AS DOUBLE) AS subtotal,
                CAST(po.admin_fee_total AS DOUBLE) AS admin_fee_total,
                CAST(po.grand_total AS DOUBLE) AS grand_total,
                CAST(po.total_net_profit AS DOUBLE) AS net_profit,
                CAST(po.total_paid AS DOUBLE) AS total_paid,
                CAST(po.change_due AS DOUBLE) AS change_due,
                po.order_status AS status
            FROM pos_orders po
            JOIN outlets o ON o.id = po.outlet_id
            JOIN users u ON u.id = po.cashier_id
            LEFT JOIN pos_payments pp ON pp.order_id = po.id
        ";

        $params = [];
        if ($userRole === 'CASHIER' && !empty($userOutlet)) {
            $sql .= " WHERE o.code = ? ";
            $params[] = $userOutlet;
        }

        $sql .= " ORDER BY po.created_at DESC LIMIT 100";
        $orders = DB::select($sql, $params);

        // Format items untuk setiap invoice
        foreach ($orders as &$order) {
            $items = DB::select("
                SELECT 
                    product_name_snap AS name,
                    item_type,
                    imei_number,
                    target_destination,
                    server_sn_token,
                    meta_data_json,
                    quantity AS qty,
                    CAST(unit_price AS DOUBLE) AS price,
                    CAST(admin_fee AS DOUBLE) AS admin_fee,
                    CAST(line_total AS DOUBLE) AS line_total,
                    CAST(line_net_profit AS DOUBLE) AS line_net_profit
                FROM pos_order_items
                WHERE order_id = UNHEX(?)
            ", [$order->id]);

            // Decode metadata JSON jika ada
            foreach ($items as &$it) {
                if (!empty($it->meta_data_json)) {
                    $it->custom_data = is_string($it->meta_data_json) ? json_decode($it->meta_data_json, true) : $it->meta_data_json;
                } else {
                    $it->custom_data = null;
                }
            }

            $order->items = $items;
        }

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Memproses checkout transaksi khusus konter HP via Stored Procedure MySQL
     */
    public function executeCheckout(Request $request): JsonResponse
    {
        $outletCode = $request->input('outlet_code', 'OUT-JKT-PST');
        $cashierIdentifier = $request->input('cashier_ulid', 'superadmin_master');
        $orderType = $request->input('order_type', 'RETAIL');
        $customerPhone = $request->input('customer_phone', '-');
        $customerName = $request->input('customer_name', 'Pelanggan Konter');
        $paymentMethod = $request->input('payment_method', 'CASH');
        $totalPaid = (float) $request->input('total_paid', 0);
        $items = $request->input('items', []);

        if (empty($items)) {
            return response()->json(['success' => false, 'message' => 'Keranjang transaksi kosong.'], 422);
        }

        $outlet = DB::selectOne("SELECT id, code FROM outlets WHERE code = ? LIMIT 1", [$outletCode]);
        if (!$outlet) {
            $outlet = DB::selectOne("SELECT id, code FROM outlets LIMIT 1");
        }

        $cashier = DB::selectOne("
            SELECT id, full_name, username 
            FROM users 
            WHERE username = ? OR full_name = ?
            LIMIT 1
        ", [$cashierIdentifier, $cashierIdentifier]);

        if (!$cashier) {
            $cashier = DB::selectOne("SELECT id, full_name, username FROM users LIMIT 1");
        }

        $itemsJson = json_encode($items);

        try {
            DB::statement("SET @p_out_invoice = '';");
            DB::statement("SET @p_out_grand_total = 0;");
            DB::statement("SET @p_out_change_due = 0;");
            DB::statement("SET @p_out_net_profit = 0;");

            DB::statement("
                CALL sp_execute_konter_transaction(
                    ?, 
                    ?, 
                    ?,
                    ?,
                    ?,
                    ?, 
                    ?, 
                    ?, 
                    @p_out_invoice, 
                    @p_out_grand_total, 
                    @p_out_change_due,
                    @p_out_net_profit
                )
            ", [
                $outlet->id,
                $cashier->id,
                $orderType,
                $customerPhone,
                $customerName,
                $itemsJson,
                $paymentMethod,
                $totalPaid
            ]);

            $result = DB::selectOne("
                SELECT 
                    @p_out_invoice AS invoice_number, 
                    @p_out_grand_total AS grand_total, 
                    @p_out_change_due AS change_due,
                    @p_out_net_profit AS net_profit
            ");

            $invoiceNumber = (string) ($result->invoice_number ?? '');
            $cashierName = (string) ($cashier->full_name ?? $cashierIdentifier);
            $outletCodeClean = (string) ($outlet->code ?? $outletCode);

            // Sanitasi UTF-8 untuk kompatibilitas JsonResponse PHP 8.2+
            $invoiceNumber = mb_convert_encoding($invoiceNumber, 'UTF-8', 'UTF-8');
            $cashierName = mb_convert_encoding($cashierName, 'UTF-8', 'UTF-8');
            $outletCodeClean = mb_convert_encoding($outletCodeClean, 'UTF-8', 'UTF-8');

            return response()->json([
                'success' => true,
                'invoice_number' => $invoiceNumber,
                'grand_total' => (float) ($result->grand_total ?? 0),
                'change_due' => (float) ($result->change_due ?? 0),
                'net_profit' => (float) ($result->net_profit ?? 0),
                'outlet_code' => $outletCodeClean,
                'cashier_name' => $cashierName,
                'message' => 'Transaksi Konter HP berhasil dieksekusi secara cerdas ke database pos_konter!'
            ]);
        } catch (\Throwable $e) {
            $errMessage = mb_convert_encoding($e->getMessage(), 'UTF-8', 'UTF-8');
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses transaksi di MySQL: ' . $errMessage
            ], 500);
        }
    }

    /**
     * Membatalkan transaksi (VOID)
     */
    public function voidOrder(Request $request): JsonResponse
    {
        $invoiceNumber = $request->input('invoice_number');
        if (empty($invoiceNumber)) {
            return response()->json(['success' => false, 'message' => 'Nomor Invoice wajib diisi.'], 422);
        }

        DB::update("UPDATE pos_orders SET order_status = 'VOID' WHERE invoice_number = ?", [$invoiceNumber]);

        return response()->json([
            'success' => true,
            'message' => "Transaksi $invoiceNumber berhasil dibatalkan (VOID)."
        ]);
    }

    /**
     * Mengambil data stok & inventaris konter
     */
    public function getStock(Request $request): JsonResponse
    {
        $outletCode = $request->query('outlet', '');

        // Ambil data outlet aktif
        $outlets = DB::select("SELECT code, name FROM outlets WHERE is_active = 1 ORDER BY code ASC");

        // Ambil stok dari inventories (dengan fallback jika belum ada baris di tabel inventories)
        $sql = "
            SELECT 
                HEX(p.id) AS id,
                p.sku,
                p.name AS product_name,
                p.product_type,
                p.is_imei_tracked,
                IFNULL(c.name, 'Aksesoris') AS category,
                p.unit,
                IFNULL(o.name, 'Outlet Utama') AS outlet_name,
                IFNULL(o.code, 'OUT-ALL') AS outlet_code,
                IFNULL(inv.current_stock, 50) AS current_stock,
                IFNULL(inv.minimum_stock_alert, 5) AS min_stock,
                CAST(p.cost_price AS DOUBLE) AS cost_price,
                CAST((IFNULL(inv.current_stock, 50) * p.cost_price) AS DOUBLE) AS total_valuation,
                DATE_FORMAT(IFNULL(inv.updated_at, p.created_at), '%Y-%m-%d %H:%i') AS last_updated
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN inventories inv ON inv.product_id = p.id
            LEFT JOIN outlets o ON o.id = inv.outlet_id
            WHERE p.is_active = 1 AND p.product_type IN ('ACCESSORY', 'GADGET_UNIT')
        ";

        $params = [];
        if (!empty($outletCode) && $outletCode !== 'ALL') {
            $sql .= " AND o.code = ? ";
            $params[] = $outletCode;
        }

        $sql .= " ORDER BY p.product_type ASC, p.name ASC";
        $stockData = DB::select($sql, $params);

        // Ambil riwayat log mutasi fisik
        $mutations = DB::select("
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as time,
                action,
                table_name as `table`,
                IFNULL(new_data_json, '') as notes
            FROM audit_logs
            WHERE table_name IN ('inventories', 'gadget_imei_inventory')
            ORDER BY created_at DESC
            LIMIT 20
        ");

        return response()->json([
            'success' => true,
            'outlets' => $outlets,
            'stock' => $stockData,
            'mutations' => $mutations
        ]);
    }

    /**
     * Mutasi Stok: Inbound (Barang Masuk) & Opname (Penyesuaian Fisik)
     */
    public function mutateStock(Request $request): JsonResponse
    {
        $type = $request->input('type', 'IN'); // IN atau OPNAME
        $sku = $request->input('sku');
        $outletCode = $request->input('outlet_code', 'OUT-BDG-DGO');
        $qty = (float) $request->input('quantity', 0);
        $notes = $request->input('notes', '');

        $product = DB::selectOne("SELECT id, name FROM products WHERE sku = ? LIMIT 1", [$sku]);
        $outlet = DB::selectOne("SELECT id, name FROM outlets WHERE code = ? LIMIT 1", [$outletCode]);

        if (!$product || !$outlet) {
            return response()->json(['success' => false, 'message' => 'Produk atau Outlet tidak valid.'], 422);
        }

        $inv = DB::selectOne("SELECT id, current_stock FROM inventories WHERE product_id = ? AND outlet_id = ? LIMIT 1", [$product->id, $outlet->id]);

        $oldStock = $inv ? (float) $inv->current_stock : 0;
        $newStock = ($type === 'IN') ? ($oldStock + $qty) : $qty; // Inbound tambah stok, Opname set stok fisik aktual

        if ($inv) {
            DB::update("UPDATE inventories SET current_stock = ?, updated_at = NOW() WHERE id = ?", [$newStock, $inv->id]);
        } else {
            DB::insert("
                INSERT INTO inventories (id, outlet_id, product_id, current_stock, minimum_stock_alert, updated_at)
                VALUES (UNHEX(REPLACE(UUID(), '-', '')), ?, ?, ?, 5, NOW())
            ", [$outlet->id, $product->id, $newStock]);
        }

        // Catat ke Audit Trail
        DB::insert("
            INSERT INTO audit_logs (id, outlet_id, table_name, record_id, action, old_data_json, new_data_json, created_at)
            VALUES (UNHEX(REPLACE(UUID(), '-', '')), ?, 'inventories', ?, ?, ?, ?, NOW())
        ", [
            $outlet->id,
            $product->id,
            $type === 'IN' ? 'UPDATE' : 'VOID',
            json_encode(['old_stock' => $oldStock]),
            json_encode([
                'type' => $type,
                'product' => $product->name,
                'sku' => $sku,
                'qty_diff' => $newStock - $oldStock,
                'new_stock' => $newStock,
                'notes' => $notes
            ])
        ]);

        return response()->json([
            'success' => true,
            'message' => "Stok untuk {$product->name} berhasil diperbarui (Stok Baru: {$newStock})."
        ]);
    }
}
