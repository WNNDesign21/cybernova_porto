-- ============================================================================
-- 002_create_dynamic_rbac_schema.sql
-- Skema Tabel Dynamic Matrix RBAC (Role, Permissions, Module Actions, & User Overrides)
-- Database Target: pos_konter (MySQL 8.0+)
-- ============================================================================

USE pos_konter;

-- 1. Tabel Master Peran / Roles Kustom Dinamis (Bebas ditambah/diubah oleh Owner)
CREATE TABLE IF NOT EXISTS `rbac_roles` (
    `id` BINARY(16) NOT NULL,
    `role_code` VARCHAR(50) NOT NULL UNIQUE,      -- e.g. 'SUPER_ADMIN', 'HEAD_CASHIER', 'INVESTOR', 'AUDITOR'
    `role_name` VARCHAR(100) NOT NULL,            -- e.g. 'Kepala Kasir & Admin Shift', 'Investor Pasif'
    `description` VARCHAR(255) NULL,
    `is_system_reserved` TINYINT(1) NOT NULL DEFAULT 0, -- 1 jika role master bawaan (tidak boleh dihapus)
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Master Modul & Hak Akses Fitur (Permissions Tree)
CREATE TABLE IF NOT EXISTS `rbac_permissions` (
    `id` BINARY(16) NOT NULL,
    `module_group` VARCHAR(50) NOT NULL,          -- e.g. 'POS_CASHIER', 'INVENTORY', 'FINANCE', 'REPORTS', 'SETTINGS'
    `permission_key` VARCHAR(100) NOT NULL UNIQUE,-- e.g. 'pos.checkout', 'pos.void_transaction', 'finance.view_profit'
    `permission_name` VARCHAR(150) NOT NULL,      -- e.g. 'Eksekusi Checkout Kasir', 'Otorisasi VOID Nota Penjualan'
    `description` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Matrix Relasi Role ke Hak Akses (Role Permissions Matrix)
CREATE TABLE IF NOT EXISTS `rbac_role_permissions` (
    `id` BINARY(16) NOT NULL,
    `role_id` BINARY(16) NOT NULL,
    `permission_id` BINARY(16) NOT NULL,
    `can_create` TINYINT(1) NOT NULL DEFAULT 1,
    `can_read` TINYINT(1) NOT NULL DEFAULT 1,
    `can_update` TINYINT(1) NOT NULL DEFAULT 1,
    `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_role_perm` (`role_id`, `permission_id`),
    CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `rbac_roles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `rbac_permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Seeder Default Matrix RBAC Konter
INSERT INTO `rbac_roles` (`id`, `role_code`, `role_name`, `description`, `is_system_reserved`, `is_active`)
VALUES
    (UNHEX(REPLACE(UUID(), '-', '')), 'SUPER_ADMIN_MASTER', 'Super Admin (Owner Toko)', 'Akses penuh tanpa batas ke seluruh konfigurasi, margin finansial, dan audit sistem.', 1, 1),
    (UNHEX(REPLACE(UUID(), '-', '')), 'OUTLET_MANAGER', 'Kepala Cabang / Manager', 'Mengelola stok, melihat laporan omzet cabang, dan otorisasi transaksi kasir.', 0, 1),
    (UNHEX(REPLACE(UUID(), '-', '')), 'HEAD_CASHIER', 'Kasir Senior / Koordinator', 'Dapat melakukan checkout, reprint nota, dan approval diskon kasir.', 0, 1),
    (UNHEX(REPLACE(UUID(), '-', '')), 'CASHIER', 'Kasir Pelaksana Shift', 'Hanya dapat melayani transaksi POS, scan barcode, dan cetak struk kasir.', 0, 1),
    (UNHEX(REPLACE(UUID(), '-', '')), 'TECHNICIAN', 'Teknisi Servis HP', 'Mencatat unit servis masuk, klaim garansi IMEI, dan suku cadang.', 0, 1),
    (UNHEX(REPLACE(UUID(), '-', '')), 'AUDITOR', 'Auditor & Akuntan Keuangan', 'Melihat buku jurnal, neraca laba rugi, dan log mutasi tanpa hak merubah data.', 0, 1)
ON DUPLICATE KEY UPDATE `role_name` = VALUES(`role_name`);

INSERT INTO `rbac_permissions` (`id`, `module_group`, `permission_key`, `permission_name`, `description`)
VALUES
    -- Operasional POS
    (UNHEX(REPLACE(UUID(), '-', '')), 'Operasional Kasir', 'pos.access', 'Buka Terminal POS', 'Akses ke antarmuka terminal kasir penjualan'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Operasional Kasir', 'pos.custom_price', 'Ubah Harga / Diskon Kasir', 'Memberi potongan harga langsung di kasir'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Operasional Kasir', 'pos.void_order', 'Otorisasi VOID Pembatalan', 'Membatalkan nota yang sudah terbit & mengembalikan stok'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Operasional Kasir', 'pos.view_history', 'Lihat Riwayat Transaksi', 'Melihat daftar nota transaksi penjualan terdahulu'),
    
    -- Inventaris & Logistik
    (UNHEX(REPLACE(UUID(), '-', '')), 'Inventaris & Stok', 'inventory.manage_sku', 'Kelola Master Produk & SKU', 'Tambah, edit, dan atur harga jual/modal produk'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Inventaris & Stok', 'inventory.manage_categories', 'Kelola Kategori & Form Schema', 'Ubah kategori dan susunan input kasir'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Inventaris & Stok', 'inventory.inbound_stock', 'Tambah Barang Masuk (Inbound)', 'Mencatat kulakan barang datang dari supplier'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Inventaris & Stok', 'inventory.stock_opname', 'Koreksi Fisik (Stock Opname)', 'Menyesuaikan selisih fisik barang hilang/rusak'),

    -- Finansial & Akuntansi
    (UNHEX(REPLACE(UUID(), '-', '')), 'Finansial & Ledger', 'finance.view_profit', 'Lihat Laba Bersih & Margin', 'Melihat angka keuntungan riil transaksi konter'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Finansial & Ledger', 'finance.view_journals', 'Buku Jurnal Umum Double-Entry', 'Melihat detail jurnal debit & kredit akuntansi'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Finansial & Ledger', 'finance.view_reports', 'Neraca & Laporan Laba Rugi', 'Melihat laporan neraca keuangan dan saldo kas/bank'),

    -- Manajemen & Kontrol
    (UNHEX(REPLACE(UUID(), '-', '')), 'Manajemen Toko', 'store.manage_outlets', 'Kelola Cabang Toko', 'Tambah dan atur cabang outlet'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Manajemen Toko', 'store.manage_users', 'Kelola Pengguna Kasir', 'Tambah kasir dan atur password akun'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Manajemen Toko', 'store.manage_rbac', 'Kelola Matriks Hak Akses (RBAC)', 'Ubah wewenang dan buat role baru bebas'),
    (UNHEX(REPLACE(UUID(), '-', '')), 'Manajemen Toko', 'store.audit_logs', 'Lihat Log Audit Sistem', 'Mengawasi jejak audit keamanan dan manipulasi data')
ON DUPLICATE KEY UPDATE `permission_name` = VALUES(`permission_name`);
