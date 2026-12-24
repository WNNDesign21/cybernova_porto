-- ============================================================================
-- sp_execute_konter_transaction.sql
-- Stored Procedure Eksekusi Transaksi Khusus Konter HP, Gadget, Tarik Tunai & PPOB
-- Database Target: pos_konter
-- ============================================================================

USE pos_konter;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_execute_konter_transaction`$$

CREATE PROCEDURE `sp_execute_konter_transaction`(
    IN p_outlet_id BINARY(16),
    IN p_cashier_id BINARY(16),
    IN p_order_type VARCHAR(50),      -- 'RETAIL', 'TARIK_TUNAI', 'SETOR_TUNAI', 'PPOB_PULSA', 'MIXED'
    IN p_customer_phone VARCHAR(30),
    IN p_customer_name VARCHAR(150),
    IN p_items_json JSON,
    IN p_payment_method VARCHAR(50),  -- 'CASH', 'TRANSFER_BANK', 'QRIS', 'POTONG_SALDO_SERVER'
    IN p_total_paid DECIMAL(15, 4),
    OUT p_out_invoice VARCHAR(100),
    OUT p_out_grand_total DECIMAL(15, 4),
    OUT p_out_change_due DECIMAL(15, 4),
    OUT p_out_net_profit DECIMAL(15, 4)
)
proc_label: BEGIN
    DECLARE v_order_id BINARY(16);
    DECLARE v_invoice_num VARCHAR(100);
    DECLARE v_subtotal DECIMAL(15, 4) DEFAULT 0.0000;
    DECLARE v_admin_fee_total DECIMAL(15, 4) DEFAULT 0.0000;
    DECLARE v_grand_total DECIMAL(15, 4) DEFAULT 0.0000;
    DECLARE v_total_profit DECIMAL(15, 4) DEFAULT 0.0000;
    DECLARE v_change_due DECIMAL(15, 4) DEFAULT 0.0000;
    
    DECLARE v_item_count INT DEFAULT 0;
    DECLARE i INT DEFAULT 0;
    
    DECLARE v_sku VARCHAR(100);
    DECLARE v_qty DECIMAL(12, 2);
    DECLARE v_imei VARCHAR(50);
    DECLARE v_dest VARCHAR(100);
    DECLARE v_sn_token VARCHAR(100);
    DECLARE v_custom_nom DECIMAL(15, 4);
    DECLARE v_custom_admin DECIMAL(15, 4);
    
    DECLARE v_prod_id BINARY(16);
    DECLARE v_prod_name VARCHAR(200);
    DECLARE v_prod_type VARCHAR(50);
    DECLARE v_item_type VARCHAR(50);
    DECLARE v_is_imei TINYINT(1);
    DECLARE v_unit_cost DECIMAL(15, 4);
    DECLARE v_unit_price DECIMAL(15, 4);
    DECLARE v_prod_admin DECIMAL(15, 4);
    DECLARE v_line_total DECIMAL(15, 4);
    DECLARE v_line_profit DECIMAL(15, 4);
    DECLARE v_final_order_type VARCHAR(50);
    DECLARE v_meta_data JSON;

    -- Exception Handler
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Normalisasi order_type sesuai ENUM pos_orders ('RETAIL', 'TARIK_TUNAI', 'SETOR_TUNAI', 'PPOB_PULSA', 'MIXED')
    IF p_order_type = 'PPOB' OR p_order_type = 'PPOB_DIGITAL' THEN
        SET v_final_order_type = 'PPOB_PULSA';
    ELSEIF p_order_type IN ('RETAIL', 'TARIK_TUNAI', 'SETOR_TUNAI', 'PPOB_PULSA', 'MIXED') THEN
        SET v_final_order_type = p_order_type;
    ELSE
        SET v_final_order_type = 'RETAIL';
    END IF;

    -- 1. Generate Invoice Number Unik
    SET v_invoice_num = CONCAT('INV/HP/', DATE_FORMAT(NOW(), '%y%m%d/'), LPAD(FLOOR(RAND() * 999999), 6, '0'));
    SET v_order_id = UNHEX(REPLACE(UUID(), '-', ''));

    -- 2. Insert Header Transaksi pos_orders terlebih dahulu agar FK pos_order_items valid
    INSERT INTO pos_orders (
        id, outlet_id, cashier_id, invoice_number, order_type, customer_phone, customer_name,
        subtotal, admin_fee_total, discount_total, tax_total, grand_total, total_net_profit,
        total_paid, change_due, order_status, created_at
    ) VALUES (
        v_order_id, p_outlet_id, p_cashier_id, v_invoice_num, v_final_order_type, p_customer_phone, p_customer_name,
        0.0000, 0.0000, 0.0000, 0.0000, 0.0000, 0.0000,
        p_total_paid, 0.0000, 'COMPLETED', NOW()
    );

    -- 3. Parsing JSON Items & Insert Items
    SET v_item_count = JSON_LENGTH(p_items_json);

    WHILE i < v_item_count DO
        SET v_sku = JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', i, '].sku')));
        SET v_qty = IFNULL(CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', i, '].qty'))) AS DECIMAL(12, 2)), 1.00);
        SET v_imei = JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', i, '].imei')));
        SET v_dest = JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', i, '].destination')));
        SET v_custom_nom = IFNULL(CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', i, '].nominal'))) AS DECIMAL(15, 4)), 0.0000);
        SET v_custom_admin = IFNULL(CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', i, '].admin_fee'))) AS DECIMAL(15, 4)), 0.0000);
        SET v_meta_data = JSON_EXTRACT(p_items_json, CONCAT('$[', i, '].custom_data'));

        -- Ambil data produk
        SELECT id, name, product_type, is_imei_tracked, cost_price, base_price, admin_fee
        INTO v_prod_id, v_prod_name, v_prod_type, v_is_imei, v_unit_cost, v_unit_price, v_prod_admin
        FROM products
        WHERE sku = v_sku AND is_active = 1
        LIMIT 1;

        IF v_prod_id IS NOT NULL THEN
            -- Kalkulasi per Tipe Transaksi Konter HP
            IF v_prod_type = 'CASH_WITHDRAWAL' OR v_prod_type = 'BANK_TRANSFER' THEN
                SET v_item_type = 'TARIK_TUNAI';
                -- Layanan Tarik / Transfer Tunai: Laba = 100% Biaya Admin
                IF v_custom_nom > 0 THEN SET v_unit_price = v_custom_nom; END IF;
                IF v_custom_admin > 0 THEN SET v_prod_admin = v_custom_admin; END IF;
                
                SET v_line_total = (v_unit_price * v_qty) + v_prod_admin;
                SET v_line_profit = v_prod_admin - v_unit_cost; -- Admin fee dikurangi biaya gateway (jika ada)
                SET v_admin_fee_total = v_admin_fee_total + v_prod_admin;
                SET v_subtotal = v_subtotal + (v_unit_price * v_qty);
            
            ELSEIF v_prod_type = 'PULSA_DATA' OR v_prod_type = 'PLN_TOKEN' OR v_prod_type = 'EMONEY_TOPUP' THEN
                SET v_item_type = 'PPOB_DIGITAL';
                -- Layanan PPOB: Laba = Selisih Harga Jual - Modal Potong Saldo
                IF v_prod_type = 'PLN_TOKEN' THEN
                    SET v_sn_token = CONCAT(FLOOR(1000 + RAND()*9000), '-', FLOOR(1000 + RAND()*9000), '-', FLOOR(1000 + RAND()*9000), '-', FLOOR(1000 + RAND()*9000), '-', FLOOR(1000 + RAND()*9000));
                ELSE
                    SET v_sn_token = CONCAT('SN', DATE_FORMAT(NOW(), '%H%i%s'), FLOOR(1000 + RAND()*9000));
                END IF;

                IF v_custom_nom > 0 THEN SET v_unit_price = v_custom_nom; END IF;

                SET v_line_total = (v_unit_price * v_qty);
                SET v_line_profit = (v_unit_price - v_unit_cost) * v_qty;
                SET v_subtotal = v_subtotal + v_line_total;

            ELSE
                SET v_item_type = 'PHYSICAL';
                -- Retail Fisik (Aksesoris / Gadget Unit): Laba = Harga Jual - Modal Grosir
                SET v_line_total = (v_unit_price * v_qty);
                SET v_line_profit = (v_unit_price - v_unit_cost) * v_qty;
                SET v_subtotal = v_subtotal + v_line_total;

                -- Potong Stok Fisik (Pessimistic Lock)
                UPDATE inventories
                SET current_stock = current_stock - v_qty, updated_at = NOW()
                WHERE outlet_id = p_outlet_id AND product_id = v_prod_id;

                -- Jika Gadget dengan IMEI, tandai SOLD
                IF v_is_imei = 1 AND v_imei IS NOT NULL AND v_imei != '' AND v_imei != 'null' THEN
                    UPDATE gadget_imei_inventory
                    SET status = 'SOLD', sold_order_id = v_order_id
                    WHERE imei_number = v_imei;
                END IF;
            END IF;

            SET v_total_profit = v_total_profit + v_line_profit;

            -- Simpan ke pos_order_items (termasuk meta_data_json dinamis)
            INSERT INTO pos_order_items (
                id, order_id, product_id, product_name_snap, item_type, imei_number, 
                target_destination, server_sn_token, meta_data_json, quantity, nominal_amount, admin_fee, 
                unit_cost, unit_price, line_total, line_net_profit
            ) VALUES (
                UNHEX(REPLACE(UUID(), '-', '')), v_order_id, v_prod_id, v_prod_name, v_item_type, v_imei,
                v_dest, v_sn_token, v_meta_data, v_qty, v_unit_price, v_prod_admin,
                v_unit_cost, v_unit_price, v_line_total, v_line_profit
            );
        END IF;

        SET i = i + 1;
    END WHILE;

    SET v_grand_total = v_subtotal + v_admin_fee_total;
    SET v_change_due = IF(p_total_paid > v_grand_total, p_total_paid - v_grand_total, 0.0000);

    -- 4. Update Header Transaksi dengan total kalkulasi final
    UPDATE pos_orders
    SET subtotal = v_subtotal,
        admin_fee_total = v_admin_fee_total,
        grand_total = v_grand_total,
        total_net_profit = v_total_profit,
        change_due = v_change_due
    WHERE id = v_order_id;

    -- 5. Insert Payment
    INSERT INTO pos_payments (
        id, order_id, payment_method, amount_paid, created_at
    ) VALUES (
        UNHEX(REPLACE(UUID(), '-', '')), v_order_id, p_payment_method, p_total_paid, NOW()
    );

    COMMIT;

    -- Output Parameters
    SET p_out_invoice = v_invoice_num;
    SET p_out_grand_total = v_grand_total;
    SET p_out_change_due = v_change_due;
    SET p_out_net_profit = v_total_profit;
END$$

DELIMITER ;
