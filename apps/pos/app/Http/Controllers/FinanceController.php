<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    /**
     * Mengambil data Jurnal Transaksi Real-Time dari pos_orders & pos_order_items
     */
    public function getJournals(Request $request): JsonResponse
    {
        $orders = DB::select("
            SELECT 
                po.invoice_number,
                DATE_FORMAT(po.created_at, '%Y-%m-%d') as tx_date,
                po.order_type,
                po.grand_total,
                po.subtotal,
                po.admin_fee_total,
                po.total_net_profit,
                u.full_name as cashier_name,
                o.name as outlet_name
            FROM pos_orders po
            LEFT JOIN users u ON u.id = po.cashier_id
            LEFT JOIN outlets o ON o.id = po.outlet_id
            WHERE po.order_status != 'VOID'
            ORDER BY po.created_at DESC
            LIMIT 50
        ");

        $journals = [];
        $totalDebitSum = 0;
        $totalCreditSum = 0;
        $typeDistribution = ['TARIK_TUNAI' => 0, 'PPOB_PULSA' => 0, 'RETAIL' => 0];
        $accountCategorySum = ['KAS_LACI' => 0, 'BANK_AGEN' => 0, 'SERVER_DIGITAL' => 0, 'LABA_JASA' => 0, 'PENDAPATAN_RETAIL' => 0];

        foreach ($orders as $ord) {
            $entries = [];
            $gt = (float) $ord->grand_total;
            $admin = (float) $ord->admin_fee_total;
            $profit = (float) $ord->total_net_profit;
            $sub = (float) $ord->subtotal;

            $totalDebitSum += $gt;
            $totalCreditSum += $gt;

            if ($ord->order_type === 'TARIK_TUNAI') {
                $typeDistribution['TARIK_TUNAI'] += $gt;
                $accountCategorySum['KAS_LACI'] += $gt;
                $accountCategorySum['BANK_AGEN'] += $sub;
                $accountCategorySum['LABA_JASA'] += $admin;

                $entries[] = ['account_code' => '1001', 'account_name' => 'Kas Laci Kasir (Cash on Hand)', 'category' => 'Aset Lancar', 'debit' => $gt, 'credit' => 0];
                $entries[] = ['account_code' => '1002', 'account_name' => 'Saldo Rekening Bank Agen (Transfer Keluar)', 'category' => 'Aset Bank', 'debit' => 0, 'credit' => $sub];
                $entries[] = ['account_code' => '4002', 'account_name' => 'Pendapatan Jasa / Biaya Admin Konter', 'category' => 'Pendapatan Laba', 'debit' => 0, 'credit' => $admin];
            } elseif ($ord->order_type === 'PPOB_PULSA' || $ord->order_type === 'DIGITAL_PPOB') {
                $typeDistribution['PPOB_PULSA'] += $gt;
                $accountCategorySum['KAS_LACI'] += $gt;
                $accountCategorySum['SERVER_DIGITAL'] += ($gt - $profit);
                $accountCategorySum['LABA_JASA'] += $profit;

                $entries[] = ['account_code' => '1001', 'account_name' => 'Kas Laci Kasir (Cash on Hand)', 'category' => 'Aset Lancar', 'debit' => $gt, 'credit' => 0];
                $entries[] = ['account_code' => '1004', 'account_name' => 'Saldo Server Agen Digipos / PLN', 'category' => 'Aset Digital', 'debit' => 0, 'credit' => ($gt - $profit)];
                $entries[] = ['account_code' => '4001', 'account_name' => 'Laba Bersih Margin Pulsa / Token', 'category' => 'Pendapatan Laba', 'debit' => 0, 'credit' => $profit];
            } else {
                $typeDistribution['RETAIL'] += $gt;
                $accountCategorySum['KAS_LACI'] += $gt;
                $accountCategorySum['PENDAPATAN_RETAIL'] += $gt;

                $entries[] = ['account_code' => '1001', 'account_name' => 'Kas Laci Kasir (Cash on Hand)', 'category' => 'Aset Lancar', 'debit' => $gt, 'credit' => 0];
                $entries[] = ['account_code' => '4001', 'account_name' => 'Pendapatan Penjualan Retail Aksesoris', 'category' => 'Pendapatan Penjualan', 'debit' => 0, 'credit' => $gt];
            }

            $journals[] = [
                'number' => 'JRN-' . str_replace('/', '-', $ord->invoice_number),
                'date' => $ord->tx_date,
                'order_type' => $ord->order_type,
                'notes' => "Transaksi {$ord->order_type} ({$ord->invoice_number}) - Kasir: {$ord->cashier_name}",
                'total' => $gt,
                'entries' => $entries
            ];
        }

        // Daily trend 7 hari
        $trendDaily = DB::select("
            SELECT 
                DATE_FORMAT(created_at, '%d %b') as day_label,
                IFNULL(SUM(grand_total), 0) as omzet,
                IFNULL(SUM(total_net_profit + admin_fee_total), 0) as profit
            FROM pos_orders
            WHERE order_status != 'VOID' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE_FORMAT(created_at, '%d %b'), DATE(created_at)
            ORDER BY DATE(created_at) ASC
        ");

        return response()->json([
            'success' => true,
            'data' => $journals,
            'analytics' => [
                'total_debit' => $totalDebitSum,
                'total_credit' => $totalCreditSum,
                'is_balanced' => ($totalDebitSum == $totalCreditSum),
                'type_distribution' => $typeDistribution,
                'account_breakdown' => $accountCategorySum,
                'trend' => $trendDaily
            ]
        ]);
    }

    /**
     * Mengambil Laporan Laba Rugi & Neraca Real-Time dari pos_konter
     */
    public function getReports(Request $request): JsonResponse
    {
        // 1. Akumulasi Penjualan & Laba Komprehensif
        $agg = DB::select("
            SELECT 
                COUNT(*) as total_tx,
                IFNULL(SUM(grand_total), 0) as total_omzet,
                IFNULL(SUM(subtotal), 0) as total_subtotal,
                IFNULL(SUM(admin_fee_total), 0) as total_admin_fee,
                IFNULL(SUM(total_net_profit), 0) as total_net_profit
            FROM pos_orders 
            WHERE order_status = 'COMPLETED'
        ")[0];

        // 2. Total Saldo Akun Finansial (Kas Laci, Bank Transfer, Server PPOB)
        $balances = DB::select("
            SELECT 
                account_type,
                account_name,
                account_number,
                CAST(current_balance AS DOUBLE) as balance
            FROM financial_accounts
            WHERE is_active = 1
        ");

        $totalCashBank = array_sum(array_column($balances, 'balance'));

        // 3. Nilai Persediaan Stok Barang Dagangan (HPP)
        $stockVal = DB::select("
            SELECT IFNULL(SUM(p.cost_price * inv.current_stock), 0) as inventory_valuation
            FROM products p
            JOIN inventories inv ON inv.product_id = p.id
            WHERE p.is_active = 1
        ")[0]->inventory_valuation ?? 0;

        $omzet = (float) $agg->total_omzet;
        $admin = (float) $agg->total_admin_fee;
        $netProfit = (float) $agg->total_net_profit;
        $hpp = max(0, $omzet - $netProfit);
        $totalAset = $totalCashBank + (float) $stockVal;

        return response()->json([
            'success' => true,
            'data' => [
                'total_omzet' => $omzet,
                'total_hpp' => $hpp,
                'total_admin_fee' => $admin,
                'total_net_profit' => $netProfit,
                'net_margin_pct' => $omzet > 0 ? round(($netProfit / $omzet) * 100, 1) : 0,
                'total_cash_bank' => (float) $totalCashBank,
                'inventory_valuation' => (float) $stockVal,
                'total_assets' => $totalAset,
                'accounts' => $balances
            ]
        ]);
    }
}
