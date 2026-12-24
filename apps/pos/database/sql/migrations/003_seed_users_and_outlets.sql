-- ============================================================================
-- 003_seed_users_and_outlets.sql
-- Seed Master Outlets, Users dengan BINARY(16) ULID, dan User Outlet Access
-- ============================================================================

USE `pos_enterprise`;

-- 1. Insert Outlets Master
INSERT INTO `outlets` (`id`, `code`, `name`, `address`, `phone`, `is_active`) VALUES
(UUID_TO_BIN('018e5f1a-8c01-7000-8000-000000000001', 1), 'OUT-JKT-01', 'Outlet Utama Jakarta (HQ Pusat)', 'Jl. Jenderal Sudirman Kav. 52-53, Jakarta Selatan', '021-5550101', 1),
(UUID_TO_BIN('018e5f1a-8c02-7000-8000-000000000002', 1), 'OUT-BDG-01', 'Outlet Bandung Dago', 'Jl. Ir. H. Juanda No. 88, Dago, Bandung', '022-7770202', 1),
(UUID_TO_BIN('018e5f1a-8c03-7000-8000-000000000003', 1), 'OUT-SBY-01', 'Outlet Surabaya Barat', 'Jl. Mayjen Sungkono No. 120, Surabaya', '031-8880303', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 2. Insert Master Users
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `full_name`, `role_code`, `is_active`, `locale_preference`) VALUES
(UUID_TO_BIN('018e5f1a-9a01-7000-8000-000000000001', 1), 'superadmin_master', 'admin@pos-enterprise.internal', '$2y$12$eX4mP1eH4sH.SeCuReP4ssW0rdF0rMasterAdminULID', 'Master Administrator', 'SUPER_ADMIN_MASTER', 1, 'id'),
(UUID_TO_BIN('018e5f1a-9a02-7000-8000-000000000002', 1), 'budi_manager_jkt', 'budi.santoso@pos-enterprise.internal', '$2y$12$eX4mP1eH4sH.SeCuReP4ssW0rdF0rBudiManager', 'Budi Santoso', 'OUTLET_MANAGER', 1, 'id'),
(UUID_TO_BIN('018e5f1a-9a03-7000-8000-000000000003', 1), 'siti_cashier_01', 'siti.rahma@pos-enterprise.internal', '$2y$12$eX4mP1eH4sH.SeCuReP4ssW0rdF0rSitiCashier', 'Siti Rahmawati', 'CASHIER', 1, 'id'),
(UUID_TO_BIN('018e5f1a-9a04-7000-8000-000000000004', 1), 'agus_cashier_02', 'agus.pratama@pos-enterprise.internal', '$2y$12$eX4mP1eH4sH.SeCuReP4ssW0rdF0rAgusCashier', 'Agus Pratama', 'CASHIER', 1, 'id'),
(UUID_TO_BIN('018e5f1a-9a05-7000-8000-000000000005', 1), 'dewi_finance', 'dewi.lestari@pos-enterprise.internal', '$2y$12$eX4mP1eH4sH.SeCuReP4ssW0rdF0rDewiFinance', 'Dewi Lestari', 'ACCOUNTANT', 1, 'id'),
(UUID_TO_BIN('018e5f1a-9a06-7000-8000-000000000006', 1), 'reza_manager_bdg', 'reza.fauzi@pos-enterprise.internal', '$2y$12$eX4mP1eH4sH.SeCuReP4ssW0rdF0rRezaManager', 'Reza Fauzi', 'OUTLET_MANAGER', 1, 'id')
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);

-- 3. Insert User Outlet Access Mappings
INSERT INTO `user_outlet_access` (`id`, `user_id`, `outlet_id`, `can_switch`) VALUES
-- Super Admin HQ Access ke seluruh outlet
(UUID_TO_BIN(UUID(), 1), UUID_TO_BIN('018e5f1a-9a01-7000-8000-000000000001', 1), UUID_TO_BIN('018e5f1a-8c01-7000-8000-000000000001', 1), 1),
(UUID_TO_BIN(UUID(), 1), UUID_TO_BIN('018e5f1a-9a01-7000-8000-000000000001', 1), UUID_TO_BIN('018e5f1a-8c02-7000-8000-000000000002', 1), 1),
(UUID_TO_BIN(UUID(), 1), UUID_TO_BIN('018e5f1a-9a01-7000-8000-000000000001', 1), UUID_TO_BIN('018e5f1a-8c03-7000-8000-000000000003', 1), 1),
-- Budi Manager Jakarta
(UUID_TO_BIN(UUID(), 1), UUID_TO_BIN('018e5f1a-9a02-7000-8000-000000000002', 1), UUID_TO_BIN('018e5f1a-8c01-7000-8000-000000000001', 1), 0),
-- Siti Kasir Jakarta
(UUID_TO_BIN(UUID(), 1), UUID_TO_BIN('018e5f1a-9a03-7000-8000-000000000003', 1), UUID_TO_BIN('018e5f1a-8c01-7000-8000-000000000001', 1), 0),
-- Agus Kasir Bandung
(UUID_TO_BIN(UUID(), 1), UUID_TO_BIN('018e5f1a-9a04-7000-8000-000000000004', 1), UUID_TO_BIN('018e5f1a-8c02-7000-8000-000000000002', 1), 0),
-- Dewi Akuntan HQ
(UUID_TO_BIN(UUID(), 1), UUID_TO_BIN('018e5f1a-9a05-7000-8000-000000000005', 1), UUID_TO_BIN('018e5f1a-8c01-7000-8000-000000000001', 1), 1),
-- Reza Manager Bandung
(UUID_TO_BIN(UUID(), 1), UUID_TO_BIN('018e5f1a-9a06-7000-8000-000000000006', 1), UUID_TO_BIN('018e5f1a-8c02-7000-8000-000000000002', 1), 0)
ON DUPLICATE KEY UPDATE `can_switch` = VALUES(`can_switch`);
