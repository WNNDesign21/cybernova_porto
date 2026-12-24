<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use App\Services\DatabaseUlidHelper;

class PosTransactionRepository
{
    /**
     * Eksekusi transaksi POS via Stored Procedure sp_execute_pos_transaction
     */
    public function executeTransaction(array $payload): array
    {
        $outletIdBin = DatabaseUlidHelper::formatToBin($payload['outlet_id']);
        $cashierIdBin = DatabaseUlidHelper::formatToBin($payload['cashier_id']);

        $stmt = DB::getPdo()->prepare("
            CALL sp_execute_pos_transaction(
                :outlet_id, :cashier_id, :invoice_no, :offline_ref,
                :subtotal, :discount, :tax, :rounding, :grand_total,
                :total_paid, :change_due, :payment_method, :items_json,
                @out_order_id, @out_status_code, @out_message
            )
        ");

        $itemsJson = json_encode($payload['items']);

        $stmt->bindParam(':outlet_id', $outletIdBin, \PDO::PARAM_LOB);
        $stmt->bindParam(':cashier_id', $cashierIdBin, \PDO::PARAM_LOB);
        $stmt->bindParam(':invoice_no', $payload['invoice_number']);
        $stmt->bindParam(':offline_ref', $payload['client_offline_ref']);
        $stmt->bindParam(':subtotal', $payload['subtotal']);
        $stmt->bindParam(':discount', $payload['discount_total']);
        $stmt->bindParam(':tax', $payload['tax_total']);
        $stmt->bindParam(':rounding', $payload['rounding_total']);
        $stmt->bindParam(':grand_total', $payload['grand_total']);
        $stmt->bindParam(':total_paid', $payload['total_paid']);
        $stmt->bindParam(':change_due', $payload['change_due']);
        $stmt->bindParam(':payment_method', $payload['payment_method']);
        $stmt->bindParam(':items_json', $itemsJson);

        $stmt->execute();
        $stmt->closeCursor();

        $output = DB::select("SELECT @out_order_id AS order_id, @out_status_code AS status_code, @out_message AS message");

        return (array) ($output[0] ?? []);
    }
}
