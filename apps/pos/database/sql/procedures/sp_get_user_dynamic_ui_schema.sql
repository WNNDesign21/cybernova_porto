-- ============================================================================
-- sp_get_user_dynamic_ui_schema.sql
-- Mengembalikan metadata halaman UI dinamis, kamus i18n, navigasi, dan hak akses
-- ============================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_get_user_dynamic_ui_schema`$$

CREATE PROCEDURE `sp_get_user_dynamic_ui_schema`(
    IN `p_user_id_bin` BINARY(16),
    IN `p_outlet_id_bin` BINARY(16),
    IN `p_page_route` VARCHAR(100),
    IN `p_locale` VARCHAR(10)
)
BEGIN
    DECLARE v_user_role VARCHAR(50);
    DECLARE v_active_locale VARCHAR(10);
    DECLARE v_theme_mode VARCHAR(20) DEFAULT 'dark';

    -- Ambil role dan locale preference user
    SELECT `role_code`, IFNULL(`locale_preference`, 'id')
    INTO v_user_role, v_active_locale
    FROM `users`
    WHERE `id` = p_user_id_bin AND `is_active` = 1;

    -- Override locale jika dikirim dari client request
    IF p_locale IS NOT NULL AND p_locale != '' THEN
        SET v_active_locale = p_locale;
    END IF;

    -- Kembalikan Result Set 1: Navigation & Allowed Pages
    SELECT 
        BIN_TO_UUID(u.`id`) AS `component_id`,
        u.`component_key`,
        u.`component_type`,
        u.`parent_key`,
        u.`display_order`,
        u.`icon_name`,
        u.`config_json`,
        IFNULL(lt.`translation_value`, u.`component_key`) AS `label`
    FROM `ui_components` u
    LEFT JOIN `language_translations` lt 
        ON lt.`locale` = v_active_locale 
        AND lt.`translation_key` = JSON_UNQUOTE(JSON_EXTRACT(u.`config_json`, '$.i18n_key'))
    WHERE u.`is_active` = 1
      AND (u.`page_route` = 'global_nav' OR u.`page_route` = p_page_route)
    ORDER BY u.`display_order` ASC;

    -- Result Set 2: Kamus Translasi untuk Halaman Aktif & Global UI
    SELECT 
        `group_name`,
        `translation_key`,
        `translation_value`
    FROM `language_translations`
    WHERE `locale` = v_active_locale;

    -- Result Set 3: Konfigurasi Sistem Dinamis (Tax, Template Kasir, Rounding)
    SELECT 
        `config_category`,
        `config_key`,
        `config_value_json`
    FROM `system_configs_json`
    WHERE `outlet_id` IS NULL OR `outlet_id` = p_outlet_id_bin;

END$$

DELIMITER ;
