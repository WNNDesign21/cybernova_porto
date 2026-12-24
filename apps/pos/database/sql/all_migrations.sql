-- ============================================================================
-- setup_database.sql
-- Setup Database pos_enterprise dan Eksekusi Migrasi & Prosedur
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `pos_enterprise` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pos_enterprise`;
-- ============================================================================
-- 001_create_core_system_tables.sql
-- Multi-Outlet POS & Financial Engine - Core Schema Migrations (MySQL 8.0+)
-- Primary Keys strictly BINARY(16) ULID/UUID v7. Zero Auto-Increment.
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Outlets / Multi-Store Registry
CREATE TABLE IF NOT EXISTS `outlets` (
    `id` BINARY(16) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `address` TEXT NULL,
    `phone` VARCHAR(50) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `configs_override_json` JSON NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Master Users & Positions
CREATE TABLE IF NOT EXISTS `users` (
    `id` BINARY(16) NOT NULL,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `role_code` VARCHAR(50) NOT NULL DEFAULT 'CASHIER', -- SUPER_ADMIN_MASTER, OUTLET_MANAGER, CASHIER, ACCOUNTANT
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `locale_preference` VARCHAR(10) NOT NULL DEFAULT 'id',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_users_role` (`role_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. User Outlet Assignment (Multi-Outlet Access)
CREATE TABLE IF NOT EXISTS `user_outlet_access` (
    `id` BINARY(16) NOT NULL,
    `user_id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `can_switch` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_outlet` (`user_id`, `outlet_id`),
    CONSTRAINT `fk_uoa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_uoa_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Dynamic UI Components Registry (Zero-Hardcode Frontend Schema)
CREATE TABLE IF NOT EXISTS `ui_components` (
    `id` BINARY(16) NOT NULL,
    `page_route` VARCHAR(100) NOT NULL, -- e.g. '/pos', '/inventory', '/finance/journals'
    `component_key` VARCHAR(100) NOT NULL, -- e.g. 'pos_header', 'checkout_btn', 'report_tabs'
    `component_type` VARCHAR(50) NOT NULL, -- 'PAGE', 'TAB', 'SECTION', 'BUTTON', 'TABLE', 'MODAL'
    `parent_key` VARCHAR(100) NULL,
    `display_order` INT NOT NULL DEFAULT 0,
    `icon_name` VARCHAR(50) NULL, -- 2D Monochrome Lucide icon name (e.g. 'shopping-cart', 'file-text')
    `permission_required` VARCHAR(100) NULL,
    `config_json` JSON NOT NULL, -- Visual layout, props, action bindings, styling classes
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_ui_route_comp` (`page_route`, `component_key`),
    INDEX `idx_ui_parent` (`parent_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Language Translations Registry (Dynamic i18n ID/EN)
CREATE TABLE IF NOT EXISTS `language_translations` (
    `id` BINARY(16) NOT NULL,
    `group_name` VARCHAR(50) NOT NULL DEFAULT 'ui', -- 'ui', 'pos', 'finance', 'validation', 'error'
    `translation_key` VARCHAR(150) NOT NULL,
    `locale` VARCHAR(10) NOT NULL, -- 'id', 'en'
    `translation_value` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lang_entry` (`group_name`, `translation_key`, `locale`),
    INDEX `idx_lang_locale` (`locale`, `group_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Granular Access Control Rules (ABAC Dynamic Engine)
CREATE TABLE IF NOT EXISTS `access_control_rules` (
    `id` BINARY(16) NOT NULL,
    `role_code` VARCHAR(50) NOT NULL,
    `resource_name` VARCHAR(100) NOT NULL, -- 'POS_ORDER', 'JOURNAL_ENTRY', 'INVENTORY_MUTATION'
    `action_type` VARCHAR(50) NOT NULL, -- 'CREATE', 'READ', 'UPDATE', 'DELETE', 'VOID', 'APPROVE'
    `condition_json` JSON NULL, -- e.g. {"max_discount_pct": 20, "operating_hours_only": true}
    `is_allowed` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_role_resource_action` (`role_code`, `resource_name`, `action_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. System Configs JSON (Dynamic Rules, Tax, Rounding, Thermal Templates)
CREATE TABLE IF NOT EXISTS `system_configs_json` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NULL, -- NULL = Global default, otherwise Outlet-specific
    `config_category` VARCHAR(50) NOT NULL, -- 'TAX_SETTINGS', 'RECEIPT_TEMPLATE', 'COA_MAPPINGS', 'ROUNDING_RULES'
    `config_key` VARCHAR(100) NOT NULL,
    `config_value_json` JSON NOT NULL,
    `is_encrypted` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cfg_outlet_key` (`outlet_id`, `config_category`, `config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Military-Grade Audit Logs (State OLD & NEW JSON Tracking)
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NULL,
    `user_id` BINARY(16) NULL,
    `table_name` VARCHAR(100) NOT NULL,
    `record_id` BINARY(16) NOT NULL,
    `action` ENUM('INSERT', 'UPDATE', 'DELETE', 'VOID', 'SECURITY_TRACE') NOT NULL,
    `old_data_json` JSON NULL,
    `new_data_json` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `error_reference_id` VARCHAR(64) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_audit_table_rec` (`table_name`, `record_id`),
    INDEX `idx_audit_created` (`created_at`),
    INDEX `idx_audit_err_ref` (`error_reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Double-Entry Accounting: Chart of Accounts (COA)
CREATE TABLE IF NOT EXISTS `accounts` (
    `id` BINARY(16) NOT NULL,
    `account_code` VARCHAR(50) NOT NULL UNIQUE,
    `account_name` VARCHAR(150) NOT NULL,
    `account_type` ENUM('ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE') NOT NULL,
    `normal_balance` ENUM('DEBIT', 'CREDIT') NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_accounts_type` (`account_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Double-Entry Accounting: Journals Header
CREATE TABLE IF NOT EXISTS `journals` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `journal_number` VARCHAR(100) NOT NULL UNIQUE,
    `transaction_date` DATE NOT NULL,
    `reference_type` VARCHAR(50) NOT NULL, -- 'POS_ORDER', 'INVENTORY_PURCHASE', 'MANUAL_JOURNAL'
    `reference_id` BINARY(16) NULL,
    `notes` TEXT NULL,
    `total_amount` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `is_balanced` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` BINARY(16) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_journals_outlet_date` (`outlet_id`, `transaction_date`),
    INDEX `idx_journals_ref` (`reference_type`, `reference_id`),
    CONSTRAINT `fk_journals_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Double-Entry Accounting: Journal Entry Details
CREATE TABLE IF NOT EXISTS `journal_details` (
    `id` BINARY(16) NOT NULL,
    `journal_id` BINARY(16) NOT NULL,
    `account_id` BINARY(16) NOT NULL,
    `debit` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `credit` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `memo` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_jd_journal` (`journal_id`),
    INDEX `idx_jd_account` (`account_id`),
    CONSTRAINT `fk_jd_journal` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_jd_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Master Product Categories
CREATE TABLE IF NOT EXISTS `categories` (
    `id` BINARY(16) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Master Products
CREATE TABLE IF NOT EXISTS `products` (
    `id` BINARY(16) NOT NULL,
    `category_id` BINARY(16) NULL,
    `sku` VARCHAR(100) NOT NULL UNIQUE,
    `barcode` VARCHAR(100) NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `base_price` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `cost_price` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `unit` VARCHAR(20) NOT NULL DEFAULT 'PCS',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_products_cat` (`category_id`),
    CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Multi-Outlet Inventories (Pessimistic Lock Protected)
CREATE TABLE IF NOT EXISTS `inventories` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `product_id` BINARY(16) NOT NULL,
    `current_stock` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `minimum_stock_alert` DECIMAL(12, 2) NOT NULL DEFAULT 5.00,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_outlet_product_inv` (`outlet_id`, `product_id`),
    INDEX `idx_inv_product` (`product_id`),
    CONSTRAINT `fk_inv_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_inv_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. POS Orders Header
CREATE TABLE IF NOT EXISTS `pos_orders` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `cashier_id` BINARY(16) NOT NULL,
    `invoice_number` VARCHAR(100) NOT NULL UNIQUE,
    `client_offline_ref` VARCHAR(100) NULL, -- Unique hash from IndexedDB client for offline deduplication
    `order_status` ENUM('COMPLETED', 'VOID', 'PENDING_SYNC') NOT NULL DEFAULT 'COMPLETED',
    `subtotal` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `discount_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `tax_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `rounding_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `grand_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `total_paid` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `change_due` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `order_notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_orders_outlet_time` (`outlet_id`, `created_at`),
    INDEX `idx_orders_offline_ref` (`client_offline_ref`),
    CONSTRAINT `fk_order_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`),
    CONSTRAINT `fk_order_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. POS Order Items
CREATE TABLE IF NOT EXISTS `pos_order_items` (
    `id` BINARY(16) NOT NULL,
    `order_id` BINARY(16) NOT NULL,
    `product_id` BINARY(16) NOT NULL,
    `product_name_snap` VARCHAR(200) NOT NULL,
    `unit_price` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `cost_price_snap` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `quantity` DECIMAL(12, 2) NOT NULL DEFAULT 1.00,
    `discount_amount` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `line_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_poi_order` (`order_id`),
    INDEX `idx_poi_product` (`product_id`),
    CONSTRAINT `fk_poi_order` FOREIGN KEY (`order_id`) REFERENCES `pos_orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_poi_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. POS Payments
CREATE TABLE IF NOT EXISTS `pos_payments` (
    `id` BINARY(16) NOT NULL,
    `order_id` BINARY(16) NOT NULL,
    `payment_method` ENUM('CASH', 'QRIS', 'DEBIT_CARD', 'CREDIT_CARD', 'TRANSFER') NOT NULL,
    `amount_paid` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `payment_reference` VARCHAR(150) NULL,
    `encrypted_gateway_payload` VARBINARY(512) NULL, -- Military AES_ENCRYPT() for card / settlement token
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_payments_order` (`order_id`),
    CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `pos_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
-- ============================================================================
-- 002_seed_dynamic_metadata_and_i18n.sql
-- Inisialisasi Master Data, UI Components JSON, Translations (ID/EN), ABAC Rules, & COA
-- ============================================================================

-- Function helper konversi UUIDv4/v7 atau string dummy ke BINARY(16)
-- 1. Inisialisasi Akun Standar (Chart of Accounts)
INSERT INTO `accounts` (`id`, `account_code`, `account_name`, `account_type`, `normal_balance`, `is_active`) VALUES
(UUID_TO_BIN(UUID(), 1), '1001', 'Kas Kasir (Cash on Hand)', 'ASSET', 'DEBIT', 1),
(UUID_TO_BIN(UUID(), 1), '1002', 'Bank / QRIS Settlement', 'ASSET', 'DEBIT', 1),
(UUID_TO_BIN(UUID(), 1), '1003', 'Persediaan Barang Dagang', 'ASSET', 'DEBIT', 1),
(UUID_TO_BIN(UUID(), 1), '4001', 'Pendapatan Penjualan POS', 'REVENUE', 'CREDIT', 1),
(UUID_TO_BIN(UUID(), 1), '5001', 'Harga Pokok Penjualan (HPP)', 'EXPENSE', 'DEBIT', 1),
(UUID_TO_BIN(UUID(), 1), '2001', 'Hutang Pajak Penjualan (PPN)', 'LIABILITY', 'CREDIT', 1)
ON DUPLICATE KEY UPDATE `account_name` = VALUES(`account_name`);

-- 2. Master Translations (Kamus Bahasa Dinamis i18n ID / EN)
INSERT INTO `language_translations` (`id`, `group_name`, `translation_key`, `locale`, `translation_value`) VALUES
-- UI General
(UUID_TO_BIN(UUID(), 1), 'ui', 'app_title', 'id', 'Sistem POS & Finansial Enterprise Multi-Outlet'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'app_title', 'en', 'Enterprise Multi-Outlet POS & Financial Engine'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_pos', 'id', 'Terminal POS'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_pos', 'en', 'POS Terminal'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_inventory', 'id', 'Inventaris & Stok'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_inventory', 'en', 'Inventory & Stock'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_analytics_outlets', 'id', 'Analitik Toko'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_analytics_outlets', 'en', 'Outlet Analytics'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_analytics_products', 'id', 'Analitik Produk'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_analytics_products', 'en', 'Product Analytics'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_finance_journals', 'id', 'Jurnal Kas & Keuangan'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_finance_journals', 'en', 'Financial Journals'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_finance_reports', 'id', 'Neraca & Laba Rugi'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_finance_reports', 'en', 'Financial Statements'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_audit_logs', 'id', 'Log Audit Sistem'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_audit_logs', 'en', 'System Audit Logs'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_master_control', 'id', 'Pusat Kendali Master'),
(UUID_TO_BIN(UUID(), 1), 'ui', 'nav_master_control', 'en', 'Master Control Plane'),
-- POS Action & Labels
(UUID_TO_BIN(UUID(), 1), 'pos', 'btn_pay', 'id', 'Proses Bayar'),
(UUID_TO_BIN(UUID(), 1), 'pos', 'btn_pay', 'en', 'Process Payment'),
(UUID_TO_BIN(UUID(), 1), 'pos', 'btn_sync_offline', 'id', 'Sinkronisasi Transaksi Offline'),
(UUID_TO_BIN(UUID(), 1), 'pos', 'btn_sync_offline', 'en', 'Sync Offline Orders'),
(UUID_TO_BIN(UUID(), 1), 'pos', 'lbl_cart_empty', 'id', 'Keranjang belanja masih kosong'),
(UUID_TO_BIN(UUID(), 1), 'pos', 'lbl_cart_empty', 'en', 'Shopping cart is empty'),
(UUID_TO_BIN(UUID(), 1), 'pos', 'lbl_grand_total', 'id', 'Total Tagihan'),
(UUID_TO_BIN(UUID(), 1), 'pos', 'lbl_grand_total', 'en', 'Grand Total')
ON DUPLICATE KEY UPDATE `translation_value` = VALUES(`translation_value`);

-- 3. Inisialisasi Dynamic UI Components (Data-Driven Frontend Layout)
INSERT INTO `ui_components` (`id`, `page_route`, `component_key`, `component_type`, `parent_key`, `display_order`, `icon_name`, `permission_required`, `config_json`) VALUES
-- Main Navigation Items
(UUID_TO_BIN(UUID(), 1), 'global_nav', 'nav_pos', 'BUTTON', NULL, 1, 'shopping-cart', 'POS_ACCESS', '{"route": "/pos", "i18n_key": "ui.nav_pos"}'),
(UUID_TO_BIN(UUID(), 1), 'global_nav', 'nav_inventory', 'BUTTON', NULL, 2, 'package', 'INVENTORY_ACCESS', '{"route": "/inventory", "i18n_key": "ui.nav_inventory"}'),
(UUID_TO_BIN(UUID(), 1), 'global_nav', 'nav_analytics_outlets', 'BUTTON', NULL, 3, 'store', 'ANALYTICS_ACCESS', '{"route": "/analytics/outlets", "i18n_key": "ui.nav_analytics_outlets"}'),
(UUID_TO_BIN(UUID(), 1), 'global_nav', 'nav_analytics_products', 'BUTTON', NULL, 4, 'bar-chart-2', 'ANALYTICS_ACCESS', '{"route": "/analytics/products", "i18n_key": "ui.nav_analytics_products"}'),
(UUID_TO_BIN(UUID(), 1), 'global_nav', 'nav_finance_journals', 'BUTTON', NULL, 5, 'book-open', 'FINANCE_ACCESS', '{"route": "/finance/journals", "i18n_key": "ui.nav_finance_journals"}'),
(UUID_TO_BIN(UUID(), 1), 'global_nav', 'nav_finance_reports', 'BUTTON', NULL, 6, 'file-text', 'FINANCE_ACCESS', '{"route": "/finance/reports", "i18n_key": "ui.nav_finance_reports"}'),
(UUID_TO_BIN(UUID(), 1), 'global_nav', 'nav_audit_logs', 'BUTTON', NULL, 7, 'shield-alert', 'AUDIT_ACCESS', '{"route": "/audit-logs", "i18n_key": "ui.nav_audit_logs"}'),
(UUID_TO_BIN(UUID(), 1), 'global_nav', 'nav_master_control', 'BUTTON', NULL, 8, 'sliders', 'MASTER_ACCESS', '{"route": "/master-control", "i18n_key": "ui.nav_master_control"}')
ON DUPLICATE KEY UPDATE `config_json` = VALUES(`config_json`);

-- 4. Inisialisasi System Configs JSON (Template Thermal, Pajak PPN 11%, Rounding)
INSERT INTO `system_configs_json` (`id`, `outlet_id`, `config_category`, `config_key`, `config_value_json`) VALUES
(UUID_TO_BIN(UUID(), 1), NULL, 'TAX_SETTINGS', 'ppn_standard', '{"is_enabled": true, "tax_pct": 11.00, "tax_name": "PPN 11%"}'),
(UUID_TO_BIN(UUID(), 1), NULL, 'RECEIPT_TEMPLATE', 'thermal_58mm', '{"width": 58, "font_family": "monospace", "show_qr_invoice": true, "header_text": "TERIMA KASIH ATAS KUNJUNGAN ANDA", "footer_text": "Barang yang sudah dibeli tidak dapat ditukar/dikembalikan."}'),
(UUID_TO_BIN(UUID(), 1), NULL, 'ROUNDING_RULES', 'currency_rounding', '{"mode": "ROUND_HALF_UP", "precision": 0}')
ON DUPLICATE KEY UPDATE `config_value_json` = VALUES(`config_value_json`);
