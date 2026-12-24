<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class MasterControlController extends Controller
{
    /**
     * Mengambil seluruh konfigurasi sistem dari tabel `system_configs_json`
     */
    public function getSettings(): JsonResponse
    {
        $configs = DB::select("
            SELECT config_category, config_key, config_value_json
            FROM system_configs_json
        ");

        $parsed = [
            'thermal_width' => '58mm',
            'receipt_header' => 'ENTERPRISE COFFEE & BAKERY',
            'receipt_footer' => 'Barang yang sudah dibeli tidak dapat ditukar. Terima kasih!',
            'show_qr_invoice' => true,
            'show_cashier_name' => true,
            'tax_rate' => 11.0,
            'max_discount' => 15.0,
            'offline_sync_hours' => '24',
            'strict_stock' => true,
            'auto_journal' => true
        ];

        foreach ($configs as $cfg) {
            $val = json_decode($cfg->config_value_json, true) ?: [];
            if ($cfg->config_category === 'RECEIPT_TEMPLATE') {
                if (isset($val['width'])) $parsed['thermal_width'] = $val['width'] . 'mm';
                if (isset($val['header_text'])) $parsed['receipt_header'] = $val['header_text'];
                if (isset($val['footer_text'])) $parsed['receipt_footer'] = $val['footer_text'];
                if (isset($val['show_qr_invoice'])) $parsed['show_qr_invoice'] = (bool) $val['show_qr_invoice'];
                if (isset($val['show_cashier_name'])) $parsed['show_cashier_name'] = (bool) $val['show_cashier_name'];
            } elseif ($cfg->config_category === 'TAX_SETTINGS') {
                if (isset($val['tax_pct'])) $parsed['tax_rate'] = (float) $val['tax_pct'];
                if (isset($val['max_discount'])) $parsed['max_discount'] = (float) $val['max_discount'];
            } elseif ($cfg->config_category === 'OPERATIONAL_POLICY') {
                if (isset($val['offline_sync_hours'])) $parsed['offline_sync_hours'] = (string) $val['offline_sync_hours'];
                if (isset($val['strict_stock'])) $parsed['strict_stock'] = (bool) $val['strict_stock'];
                if (isset($val['auto_journal'])) $parsed['auto_journal'] = (bool) $val['auto_journal'];
            }
        }

        return response()->json([
            'success' => true,
            'data' => $parsed
        ]);
    }

    /**
     * Menyimpan pembaruan konfigurasi UI ke tabel `system_configs_json`
     */
    public function saveSettings(Request $request): JsonResponse
    {
        $thermalWidth = $request->input('thermal_width', '58mm');
        $widthNum = (int) filter_var($thermalWidth, FILTER_SANITIZE_NUMBER_INT) ?: 58;

        $receiptData = [
            'width' => $widthNum,
            'font_family' => 'monospace',
            'show_qr_invoice' => (bool) $request->input('show_qr_invoice', true),
            'show_cashier_name' => (bool) $request->input('show_cashier_name', true),
            'header_text' => $request->input('receipt_header', 'ENTERPRISE COFFEE & BAKERY'),
            'footer_text' => $request->input('receipt_footer', 'Terima kasih atas kunjungan Anda!')
        ];

        $taxData = [
            'is_enabled' => true,
            'tax_pct' => (float) $request->input('tax_rate', 11.0),
            'max_discount' => (float) $request->input('max_discount', 15.0),
            'tax_name' => 'PPN ' . $request->input('tax_rate', 11.0) . '%'
        ];

        $operationalData = [
            'offline_sync_hours' => (int) $request->input('offline_sync_hours', 24),
            'strict_stock' => (bool) $request->input('strict_stock', true),
            'auto_journal' => (bool) $request->input('auto_journal', true)
        ];

        // 1. Simpan RECEIPT_TEMPLATE
        DB::statement("
            INSERT INTO system_configs_json (id, outlet_id, config_category, config_key, config_value_json)
            VALUES (UUID_TO_BIN(UUID(), 1), NULL, 'RECEIPT_TEMPLATE', 'thermal_config', ?)
            ON DUPLICATE KEY UPDATE config_value_json = VALUES(config_value_json)
        ", [json_encode($receiptData)]);

        // 2. Simpan TAX_SETTINGS
        DB::statement("
            INSERT INTO system_configs_json (id, outlet_id, config_category, config_key, config_value_json)
            VALUES (UUID_TO_BIN(UUID(), 1), NULL, 'TAX_SETTINGS', 'ppn_standard', ?)
            ON DUPLICATE KEY UPDATE config_value_json = VALUES(config_value_json)
        ", [json_encode($taxData)]);

        // 3. Simpan OPERATIONAL_POLICY
        DB::statement("
            INSERT INTO system_configs_json (id, outlet_id, config_category, config_key, config_value_json)
            VALUES (UUID_TO_BIN(UUID(), 1), NULL, 'OPERATIONAL_POLICY', 'general_policy', ?)
            ON DUPLICATE KEY UPDATE config_value_json = VALUES(config_value_json)
        ", [json_encode($operationalData)]);

        // Catat Audit Trail
        DB::insert("
            INSERT INTO audit_logs (id, outlet_id, user_id, table_name, record_id, action, new_data_json, created_at)
            VALUES (UUID_TO_BIN(UUID(), 1), NULL, NULL, 'system_configs_json', UUID_TO_BIN(UUID(), 1), 'UPDATE', ?, NOW())
        ", [json_encode($request->all())]);

        return response()->json([
            'success' => true,
            'message' => 'Seluruh pengaturan sistem berhasil disimpan ke database MySQL system_configs_json.'
        ]);
    }
}
