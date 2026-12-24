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
