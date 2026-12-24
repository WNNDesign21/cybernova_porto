-- ============================================================================
-- 001_create_pos_konter_schema.sql
-- Database Schema Khusus Konter HP, Gadget, Tarik Tunai & PPOB
-- Database Target: pos_konter (MySQL 8.0+)
-- ============================================================================

USE pos_konter;

-- 1. Outlets / Cabang Konter
CREATE TABLE IF NOT EXISTS `outlets` (
    `id` BINARY(16) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `address` TEXT NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users (Bcrypt Password & Role-Based Access)
CREATE TABLE IF NOT EXISTS `users` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NULL,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `full_name` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('SUPER_ADMIN_MASTER', 'OUTLET_MANAGER', 'CASHIER', 'TECHNICIAN') NOT NULL DEFAULT 'CASHIER',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_users_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. User Outlet Assignment (Multi-Outlet Access)
CREATE TABLE IF NOT EXISTS `user_outlet_access` (
    `id` BINARY(16) NOT NULL,
    `user_id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_outlet` (`user_id`, `outlet_id`),
    CONSTRAINT `fk_uoa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_uoa_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Kategori Produk Konter
CREATE TABLE IF NOT EXISTS `categories` (
    `id` BINARY(16) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `type` ENUM('PHYSICAL', 'DIGITAL_PPOB', 'FINANCIAL_SERVICE') NOT NULL DEFAULT 'PHYSICAL',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Master Produk & Layanan Konter
CREATE TABLE IF NOT EXISTS `products` (
    `id` BINARY(16) NOT NULL,
    `category_id` BINARY(16) NULL,
    `sku` VARCHAR(100) NOT NULL UNIQUE,
    `barcode` VARCHAR(100) NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `brand` VARCHAR(100) NULL,
    `provider_code` VARCHAR(50) NULL, -- Telkomsel, Indosat, XL, PLN, DANA, BCA
    `product_type` ENUM('ACCESSORY', 'GADGET_UNIT', 'PULSA_DATA', 'PLN_TOKEN', 'EMONEY_TOPUP', 'CASH_WITHDRAWAL', 'BANK_TRANSFER') NOT NULL,
    `is_imei_tracked` TINYINT(1) NOT NULL DEFAULT 0,
    `cost_price` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000, -- Modal grosir / modal server
    `base_price` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000, -- Harga jual konsumen / Nominal pokok
    `admin_fee` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,  -- Biaya admin untuk tarik/setor tunai
    `unit` VARCHAR(20) NOT NULL DEFAULT 'PCS',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Inventaris Stok Fisik & IMEI Tracking
CREATE TABLE IF NOT EXISTS `inventories` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `product_id` BINARY(16) NOT NULL,
    `current_stock` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `minimum_stock_alert` DECIMAL(12, 2) NOT NULL DEFAULT 5.00,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_outlet_prod` (`outlet_id`, `product_id`),
    CONSTRAINT `fk_inv_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_inv_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Pelacakan Serial Number / IMEI Khusus Handphone & Gadget
CREATE TABLE IF NOT EXISTS `gadget_imei_inventory` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `product_id` BINARY(16) NOT NULL,
    `imei_number` VARCHAR(50) NOT NULL UNIQUE,
    `status` ENUM('AVAILABLE', 'SOLD', 'DEFECT_RETURN', 'RESERVED') NOT NULL DEFAULT 'AVAILABLE',
    `warranty_months` INT NOT NULL DEFAULT 12,
    `sold_order_id` BINARY(16) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_imei_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`),
    CONSTRAINT `fk_imei_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Akun Kas & Saldo Digital Multi-Bank / Server Agen
CREATE TABLE IF NOT EXISTS `financial_accounts` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `account_type` ENUM('CASH_DRAWER', 'BANK_ACCOUNT', 'PPOB_SERVER_WALLET', 'EDC_SETTLEMENT') NOT NULL,
    `account_name` VARCHAR(150) NOT NULL, -- e.g. 'Kas Fisik Laci', 'Rekening Agen BCA', 'Saldo Server Digipos'
    `account_number` VARCHAR(100) NULL,
    `current_balance` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_fa_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. POS Orders Header
CREATE TABLE IF NOT EXISTS `pos_orders` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NOT NULL,
    `cashier_id` BINARY(16) NOT NULL,
    `invoice_number` VARCHAR(100) NOT NULL UNIQUE,
    `order_type` ENUM('RETAIL', 'TARIK_TUNAI', 'SETOR_TUNAI', 'PPOB_PULSA', 'MIXED') NOT NULL DEFAULT 'RETAIL',
    `customer_phone` VARCHAR(30) NULL,
    `customer_name` VARCHAR(150) NULL,
    `subtotal` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `admin_fee_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `discount_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `tax_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `grand_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `total_net_profit` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000, -- Laba riil transaksi
    `total_paid` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `change_due` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `order_status` ENUM('COMPLETED', 'VOID', 'PENDING_SERVER') NOT NULL DEFAULT 'COMPLETED',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_po_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`),
    CONSTRAINT `fk_po_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. POS Order Items (Mencakup IMEI, No HP Pelanggan & Token PLN)
CREATE TABLE IF NOT EXISTS `pos_order_items` (
    `id` BINARY(16) NOT NULL,
    `order_id` BINARY(16) NOT NULL,
    `product_id` BINARY(16) NOT NULL,
    `product_name_snap` VARCHAR(200) NOT NULL,
    `item_type` ENUM('PHYSICAL', 'TARIK_TUNAI', 'SETOR_TUNAI', 'PPOB_DIGITAL') NOT NULL,
    `imei_number` VARCHAR(50) NULL,
    `target_destination` VARCHAR(100) NULL, -- No HP / No Rekening / No Meteran PLN
    `server_sn_token` VARCHAR(100) NULL,   -- Nomor Token Listrik PLN / Ref SN Server Pulsa
    `quantity` DECIMAL(12, 2) NOT NULL DEFAULT 1.00,
    `nominal_amount` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `admin_fee` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `unit_cost` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `unit_price` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `line_total` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `line_net_profit` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_poi_order` FOREIGN KEY (`order_id`) REFERENCES `pos_orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_poi_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Pembayaran & Mutasi Kasir
CREATE TABLE IF NOT EXISTS `pos_payments` (
    `id` BINARY(16) NOT NULL,
    `order_id` BINARY(16) NOT NULL,
    `financial_account_id` BINARY(16) NULL,
    `payment_method` ENUM('CASH', 'TRANSFER_BANK', 'QRIS', 'POTONG_SALDO_SERVER') NOT NULL,
    `amount_paid` DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `pos_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Audit Logs & System Configs
CREATE TABLE IF NOT EXISTS `system_configs_json` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NULL,
    `config_category` VARCHAR(50) NOT NULL,
    `config_key` VARCHAR(100) NOT NULL,
    `config_value_json` JSON NOT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cfg_konter` (`outlet_id`, `config_category`, `config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BINARY(16) NOT NULL,
    `outlet_id` BINARY(16) NULL,
    `user_id` BINARY(16) NULL,
    `table_name` VARCHAR(100) NOT NULL,
    `record_id` BINARY(16) NOT NULL,
    `action` ENUM('INSERT', 'UPDATE', 'DELETE', 'VOID', 'SECURITY_TRACE') NOT NULL,
    `old_data_json` JSON NULL,
    `new_data_json` JSON NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
