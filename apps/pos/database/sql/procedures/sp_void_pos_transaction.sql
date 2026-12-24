-- ============================================================================
-- sp_void_pos_transaction.sql
-- Stored Procedure VOID Transaksi: Kembalikan Stok, Jurnal Pembalik, & Ubah Status
-- ============================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_void_pos_transaction`$$

CREATE PROCEDURE `sp_void_pos_transaction`(
    IN `p_invoice_number` VARCHAR(100),
    IN `p_void_reason` TEXT,
    IN `p_user_id_bin` BINARY(16),
    OUT `p_out_status_code` VARCHAR(20),
    OUT `p_out_message` VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_order_id_bin BINARY(16);
    DECLARE v_outlet_id_bin BINARY(16);
    DECLARE v_order_status VARCHAR(20);
    DECLARE v_grand_total DECIMAL(15, 4);
    DECLARE v_subtotal DECIMAL(15, 4);
    DECLARE v_tax_total DECIMAL(15, 4);
    
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_prod_id BINARY(16);
    DECLARE v_qty DECIMAL(12, 2);
    DECLARE v_cost DECIMAL(15, 4);
    DECLARE v_total_cogs DECIMAL(15, 4) DEFAULT 0.0000;
    
    DECLARE v_reversal_journal_id BINARY(16);
    DECLARE v_acc_cash_id BINARY(16);
    DECLARE v_acc_rev_id BINARY(16);
    DECLARE v_acc_tax_id BINARY(16);
    DECLARE v_acc_cogs_id BINARY(16);
    DECLARE v_acc_inv_id BINARY(16);

    DECLARE cur_items CURSOR FOR 
        SELECT `product_id`, `quantity`, `cost_price_snap`
        FROM `pos_order_items`
        WHERE `order_id` = v_order_id_bin;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_out_status_code = 'ERR_SQL_EXCEPTION';
        SET p_out_message = 'Fatal Database Exception during VOID. Rollback executed.';
    END;

    -- 1. Cari Order
    SELECT `id`, `outlet_id`, `order_status`, `grand_total`, `subtotal`, `tax_total`
    INTO v_order_id_bin, v_outlet_id_bin, v_order_status, v_grand_total, v_subtotal, v_tax_total
    FROM `pos_orders`
    WHERE `invoice_number` = p_invoice_number
    LIMIT 1;

    IF v_order_id_bin IS NULL THEN
        SET p_out_status_code = 'ORDER_NOT_FOUND';
        SET p_out_message = 'Nomor invoice tidak ditemukan dalam database.';
        LEAVE proc_label;
    END IF;

    IF v_order_status = 'VOID' THEN
        SET p_out_status_code = 'ALREADY_VOID';
        SET p_out_message = 'Transaksi ini sudah berstatus VOID sebelumnya.';
        LEAVE proc_label;
    END IF;

    START TRANSACTION;

    -- 2. Ubah Status Order menjadi VOID
    UPDATE `pos_orders`
    SET `order_status` = 'VOID',
        `order_notes` = CONCAT(IFNULL(`order_notes`, ''), ' | VOID: ', IFNULL(p_void_reason, 'Pembatalan Transaksi Kasir'))
    WHERE `id` = v_order_id_bin;

    -- 3. Kembalikan Stok Fisik ke Inventaris Outlet (Pessimistic Lock)
    OPEN cur_items;
    read_loop: LOOP
        FETCH cur_items INTO v_prod_id, v_qty, v_cost;
        IF done THEN
            LEAVE read_loop;
        END IF;

        UPDATE `inventories`
        SET `current_stock` = `current_stock` + v_qty
        WHERE `outlet_id` = v_outlet_id_bin AND `product_id` = v_prod_id;

        SET v_total_cogs = v_total_cogs + (v_qty * v_cost);
    END LOOP;
    CLOSE cur_items;

    -- 4. Otomasi Jurnal Pembalik Akuntansi (Reversal Double-Entry)
    SET v_reversal_journal_id = UUID_TO_BIN(UUID(), 1);
    SELECT `id` INTO v_acc_cash_id FROM `accounts` WHERE `account_code` = '1001' LIMIT 1;
    SELECT `id` INTO v_acc_rev_id FROM `accounts` WHERE `account_code` = '4001' LIMIT 1;
    SELECT `id` INTO v_acc_tax_id FROM `accounts` WHERE `account_code` = '2001' LIMIT 1;
    SELECT `id` INTO v_acc_cogs_id FROM `accounts` WHERE `account_code` = '5001' LIMIT 1;
    SELECT `id` INTO v_acc_inv_id FROM `accounts` WHERE `account_code` = '1003' LIMIT 1;

    INSERT INTO `journals` (`id`, `outlet_id`, `journal_number`, `transaction_date`, `reference_type`, `reference_id`, `notes`, `total_amount`, `created_by`)
    VALUES (v_reversal_journal_id, v_outlet_id_bin, CONCAT('REV-POS-', p_invoice_number), CURDATE(), 'VOID_REVERSAL', v_order_id_bin, CONCAT('VOID Reversal: ', p_invoice_number), v_grand_total, p_user_id_bin);

    -- Debit: Pendapatan Penjualan (Pembalik)
    INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
    VALUES (UUID_TO_BIN(UUID(), 1), v_reversal_journal_id, v_acc_rev_id, v_subtotal, 0.0000, 'Pembalikan Pendapatan VOID');

    -- Debit: Hutang Pajak (Pembalik jika ada)
    IF v_tax_total > 0 THEN
        INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
        VALUES (UUID_TO_BIN(UUID(), 1), v_reversal_journal_id, v_acc_tax_id, v_tax_total, 0.0000, 'Pembalikan Hutang Pajak VOID');
    END IF;

    -- Credit: Kas/Bank (Pengembalian Uang)
    INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
    VALUES (UUID_TO_BIN(UUID(), 1), v_reversal_journal_id, v_acc_cash_id, 0.0000, v_grand_total, 'Pengembalian Dana Kas VOID');

    -- Pembalik HPP & Persediaan
    IF v_total_cogs > 0 THEN
        INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
        VALUES (UUID_TO_BIN(UUID(), 1), v_reversal_journal_id, v_acc_inv_id, v_total_cogs, 0.0000, 'Pengembalian Nilai Stok VOID');

        INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
        VALUES (UUID_TO_BIN(UUID(), 1), v_reversal_journal_id, v_acc_cogs_id, 0.0000, v_total_cogs, 'Pembalikan HPP VOID');
    END IF;

    -- 5. Catat ke Audit Log
    INSERT INTO `audit_logs` (`id`, `outlet_id`, `user_id`, `table_name`, `record_id`, `action`, `new_data_json`, `created_at`)
    VALUES (UUID_TO_BIN(UUID(), 1), v_outlet_id_bin, p_user_id_bin, 'pos_orders', v_order_id_bin, 'VOID', JSON_OBJECT('invoice', p_invoice_number, 'status', 'VOID', 'reason', p_void_reason), NOW());

    COMMIT;

    SET p_out_status_code = 'SUCCESS';
    SET p_out_message = 'Transaksi berhasil di-VOID permanen di database. Stok dikembalikan dan jurnal pembalik diterbitkan.';
END$$

DELIMITER ;
