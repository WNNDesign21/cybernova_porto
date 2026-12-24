-- ============================================================================
-- trg_audit_mutations.sql
-- Trigger Audit Log Otomatis untuk Pencatatan JSON State OLD & NEW
-- ============================================================================

DELIMITER $$

DROP TRIGGER IF EXISTS `trg_audit_pos_orders_update`$$

CREATE TRIGGER `trg_audit_pos_orders_update`
AFTER UPDATE ON `pos_orders`
FOR EACH ROW
BEGIN
    INSERT INTO `audit_logs` (
        `id`, `outlet_id`, `user_id`, `table_name`, `record_id`,
        `action`, `old_data_json`, `new_data_json`, `created_at`
    ) VALUES (
        UUID_TO_BIN(UUID(), 1),
        NEW.`outlet_id`,
        NEW.`cashier_id`,
        'pos_orders',
        NEW.`id`,
        'UPDATE',
        JSON_OBJECT(
            'order_status', OLD.`order_status`,
            'grand_total', OLD.`grand_total`,
            'updated_at', OLD.`created_at`
        ),
        JSON_OBJECT(
            'order_status', NEW.`order_status`,
            'grand_total', NEW.`grand_total`
        ),
        NOW()
    );
END$$

DROP TRIGGER IF EXISTS `trg_audit_inventories_update`$$

CREATE TRIGGER `trg_audit_inventories_update`
AFTER UPDATE ON `inventories`
FOR EACH ROW
BEGIN
    IF OLD.`current_stock` != NEW.`current_stock` THEN
        INSERT INTO `audit_logs` (
            `id`, `outlet_id`, `user_id`, `table_name`, `record_id`,
            `action`, `old_data_json`, `new_data_json`, `created_at`
        ) VALUES (
            UUID_TO_BIN(UUID(), 1),
            NEW.`outlet_id`,
            NULL,
            'inventories',
            NEW.`id`,
            'UPDATE',
            JSON_OBJECT(
                'product_id', LOWER(HEX(NEW.`product_id`)),
                'old_stock', OLD.`current_stock`
            ),
            JSON_OBJECT(
                'product_id', LOWER(HEX(NEW.`product_id`)),
                'new_stock', NEW.`current_stock`,
                'diff', (NEW.`current_stock` - OLD.`current_stock`)
            ),
            NOW()
        );
    END IF;
END$$

DELIMITER ;
