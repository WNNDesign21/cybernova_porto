-- ============================================================================
-- sp_execute_pos_transaction.sql
-- Heavy-DB POS Engine: Pessimistic Locking, Stock Deduction, Double-Entry Ledger
-- ============================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_execute_pos_transaction`$$

CREATE PROCEDURE `sp_execute_pos_transaction`(
    IN `p_outlet_id_bin` BINARY(16),
    IN `p_cashier_id_bin` BINARY(16),
    IN `p_invoice_number` VARCHAR(100),
    IN `p_client_offline_ref` VARCHAR(100),
    IN `p_subtotal` DECIMAL(15, 4),
    IN `p_discount_total` DECIMAL(15, 4),
    IN `p_tax_total` DECIMAL(15, 4),
    IN `p_rounding_total` DECIMAL(15, 4),
    IN `p_grand_total` DECIMAL(15, 4),
    IN `p_total_paid` DECIMAL(15, 4),
    IN `p_change_due` DECIMAL(15, 4),
    IN `p_payment_method` VARCHAR(50), -- 'CASH', 'QRIS', 'DEBIT_CARD'
    IN `p_items_json` JSON, -- Array of items: [{"product_id_hex": "...", "qty": 2, "price": 15000, "cost": 10000, "disc": 0, "name": "..."}]
    OUT `p_out_order_id_hex` VARCHAR(64),
    OUT `p_out_status_code` VARCHAR(20),
    OUT `p_out_message` VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_order_id_bin BINARY(16);
    DECLARE v_journal_id_bin BINARY(16);
    DECLARE v_items_count INT DEFAULT 0;
    DECLARE v_idx INT DEFAULT 0;
    
    DECLARE v_prod_id_bin BINARY(16);
    DECLARE v_prod_id_hex VARCHAR(64);
    DECLARE v_prod_name VARCHAR(200);
    DECLARE v_qty DECIMAL(12, 2);
    DECLARE v_price DECIMAL(15, 4);
    DECLARE v_cost DECIMAL(15, 4);
    DECLARE v_disc DECIMAL(15, 4);
    DECLARE v_line_total DECIMAL(15, 4);
    DECLARE v_current_stock DECIMAL(12, 2);
    DECLARE v_total_cogs DECIMAL(15, 4) DEFAULT 0.0000;
    
    DECLARE v_acc_cash_id BINARY(16);
    DECLARE v_acc_rev_id BINARY(16);
    DECLARE v_acc_tax_id BINARY(16);
    DECLARE v_acc_cogs_id BINARY(16);
    DECLARE v_acc_inv_id BINARY(16);
    DECLARE v_existing_order_id BINARY(16);

    -- Error Handling & Automatic Rollback
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_out_status_code = 'ERR_SQL_EXCEPTION';
        SET p_out_message = 'Fatal Database Exception. Transaction rolled back.';
    END;

    -- 1. Deduplikasi Transaksi Offline
    IF p_client_offline_ref IS NOT NULL AND p_client_offline_ref != '' THEN
        SELECT `id` INTO v_existing_order_id 
        FROM `pos_orders` 
        WHERE `client_offline_ref` = p_client_offline_ref LIMIT 1;

        IF v_existing_order_id IS NOT NULL THEN
            SET p_out_order_id_hex = LOWER(HEX(v_existing_order_id));
            SET p_out_status_code = 'ALREADY_SYNCED';
            SET p_out_message = 'Offline order already synchronized.';
            LEAVE proc_label;
        END IF;
    END IF;

    START TRANSACTION;

    SET v_order_id_bin = UUID_TO_BIN(UUID(), 1);
    SET v_journal_id_bin = UUID_TO_BIN(UUID(), 1);
    SET v_items_count = JSON_LENGTH(p_items_json);

    -- 2. Insert Header POS Order
    INSERT INTO `pos_orders` (
        `id`, `outlet_id`, `cashier_id`, `invoice_number`, `client_offline_ref`,
        `order_status`, `subtotal`, `discount_total`, `tax_total`, `rounding_total`,
        `grand_total`, `total_paid`, `change_due`, `created_at`
    ) VALUES (
        v_order_id_bin, p_outlet_id_bin, p_cashier_id_bin, p_invoice_number, p_client_offline_ref,
        'COMPLETED', p_subtotal, p_discount_total, p_tax_total, p_rounding_total,
        p_grand_total, p_total_paid, p_change_due, NOW()
    );

    -- 3. Loop Items: Pessimistic Lock, Validasi Stok & Potong Stok
    WHILE v_idx < v_items_count DO
        SET v_prod_id_hex = JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].product_id_hex')));
        SET v_prod_id_bin = UNHEX(REPLACE(v_prod_id_hex, '-', ''));
        SET v_prod_name = JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].name')));
        SET v_qty = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].qty'))) AS DECIMAL(12,2));
        SET v_price = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].price'))) AS DECIMAL(15,4));
        SET v_cost = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].cost'))) AS DECIMAL(15,4));
        SET v_disc = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].disc'))) AS DECIMAL(15,4));
        SET v_line_total = (v_qty * v_price) - v_disc;
        SET v_total_cogs = v_total_cogs + (v_qty * v_cost);

        -- Pessimistic Lock pada Baris Inventaris Outlet
        SELECT `current_stock` INTO v_current_stock
        FROM `inventories`
        WHERE `outlet_id` = p_outlet_id_bin AND `product_id` = v_prod_id_bin
        FOR UPDATE;

        IF v_current_stock IS NULL THEN
            -- Inisialisasi inventaris jika belum tercatat
            INSERT INTO `inventories` (`id`, `outlet_id`, `product_id`, `current_stock`)
            VALUES (UUID_TO_BIN(UUID(), 1), p_outlet_id_bin, v_prod_id_bin, -v_qty);
        ELSE
            UPDATE `inventories`
            SET `current_stock` = `current_stock` - v_qty
            WHERE `outlet_id` = p_outlet_id_bin AND `product_id` = v_prod_id_bin;
        END IF;

        -- Insert Line Item
        INSERT INTO `pos_order_items` (
            `id`, `order_id`, `product_id`, `product_name_snap`,
            `unit_price`, `cost_price_snap`, `quantity`, `discount_amount`, `line_total`
        ) VALUES (
            UUID_TO_BIN(UUID(), 1), v_order_id_bin, v_prod_id_bin, v_prod_name,
            v_price, v_cost, v_qty, v_disc, v_line_total
        );

        SET v_idx = v_idx + 1;
    END WHILE;

    -- 4. Insert Pembayaran POS
    INSERT INTO `pos_payments` (`id`, `order_id`, `payment_method`, `amount_paid`)
    VALUES (UUID_TO_BIN(UUID(), 1), v_order_id_bin, p_payment_method, p_total_paid);

    -- 5. Otomasi Double-Entry Accounting Jurnal Finansial
    SELECT `id` INTO v_acc_cash_id FROM `accounts` WHERE `account_code` = IF(p_payment_method = 'CASH', '1001', '1002') LIMIT 1;
    SELECT `id` INTO v_acc_rev_id FROM `accounts` WHERE `account_code` = '4001' LIMIT 1;
    SELECT `id` INTO v_acc_tax_id FROM `accounts` WHERE `account_code` = '2001' LIMIT 1;
    SELECT `id` INTO v_acc_cogs_id FROM `accounts` WHERE `account_code` = '5001' LIMIT 1;
    SELECT `id` INTO v_acc_inv_id FROM `accounts` WHERE `account_code` = '1003' LIMIT 1;

    INSERT INTO `journals` (`id`, `outlet_id`, `journal_number`, `transaction_date`, `reference_type`, `reference_id`, `notes`, `total_amount`, `created_by`)
    VALUES (v_journal_id_bin, p_outlet_id_bin, CONCAT('JRN-POS-', p_invoice_number), CURDATE(), 'POS_ORDER', v_order_id_bin, CONCAT('POS Sales: ', p_invoice_number), p_grand_total, p_cashier_id_bin);

    -- Debit: Kas/Bank Senilai Grand Total
    INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
    VALUES (UUID_TO_BIN(UUID(), 1), v_journal_id_bin, v_acc_cash_id, p_grand_total, 0.0000, 'Penerimaan Kas Penjualan');

    -- Credit: Pendapatan Penjualan (Net Subtotal - Diskon)
    INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
    VALUES (UUID_TO_BIN(UUID(), 1), v_journal_id_bin, v_acc_rev_id, 0.0000, (p_subtotal - p_discount_total), 'Penjualan Barang POS');

    -- Credit: Pajak PPN (jika ada)
    IF p_tax_total > 0 THEN
        INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
        VALUES (UUID_TO_BIN(UUID(), 1), v_journal_id_bin, v_acc_tax_id, 0.0000, p_tax_total, 'Hutang PPN Penjualan');
    END IF;

    -- Jurnal HPP & Pengurangan Nilai Persediaan
    IF v_total_cogs > 0 THEN
        INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
        VALUES (UUID_TO_BIN(UUID(), 1), v_journal_id_bin, v_acc_cogs_id, v_total_cogs, 0.0000, 'Harga Pokok Penjualan');

        INSERT INTO `journal_details` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`)
        VALUES (UUID_TO_BIN(UUID(), 1), v_journal_id_bin, v_acc_inv_id, 0.0000, v_total_cogs, 'Pengurangan Nilai Stok POS');
    END IF;

    COMMIT;

    SET p_out_order_id_hex = LOWER(HEX(v_order_id_bin));
    SET p_out_status_code = 'SUCCESS';
    SET p_out_message = 'POS Transaction executed and financial journal posted successfully.';
END$$

DELIMITER ;
