-- ============================================================================
-- 000_compatibility_functions.sql
-- Kompatibilitas fungsi UUID_TO_BIN & BIN_TO_UUID untuk MySQL 8.0 & MariaDB 10.4+
-- ============================================================================

DELIMITER $$

CREATE FUNCTION IF NOT EXISTS `UUID_TO_BIN`(uuid_str VARCHAR(36), swap_flag INT)
RETURNS BINARY(16)
DETERMINISTIC
CONTAINS SQL
BEGIN
    DECLARE hex_str VARCHAR(32);
    SET hex_str = REPLACE(uuid_str, '-', '');
    IF swap_flag = 1 THEN
        -- Swap time fields for optimized indexing
        RETURN UNHEX(CONCAT(
            SUBSTR(hex_str, 13, 4),
            SUBSTR(hex_str, 9, 4),
            SUBSTR(hex_str, 1, 8),
            SUBSTR(hex_str, 17, 16)
        ));
    ELSE
        RETURN UNHEX(hex_str);
    END IF;
END$$

CREATE FUNCTION IF NOT EXISTS `BIN_TO_UUID`(bin_val BINARY(16))
RETURNS VARCHAR(36)
DETERMINISTIC
CONTAINS SQL
BEGIN
    DECLARE hex_str VARCHAR(32);
    SET hex_str = LOWER(HEX(bin_val));
    RETURN CONCAT(
        SUBSTR(hex_str, 1, 8), '-',
        SUBSTR(hex_str, 9, 4), '-',
        SUBSTR(hex_str, 13, 4), '-',
        SUBSTR(hex_str, 17, 4), '-',
        SUBSTR(hex_str, 21, 12)
    );
END$$

DELIMITER ;
