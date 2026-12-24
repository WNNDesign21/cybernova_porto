-- ============================================================================
-- 005_reset_user_passwords.sql
-- Set password bcrypt terverifikasi untuk 'password123'
-- ============================================================================

USE `pos_enterprise`;

UPDATE `users`
SET `password_hash` = '$2y$10$L53xPatcoDxjb7yQRbkAZOLMXOI1s9D//rm49RLJI0xOJKETUobzu'
WHERE `is_active` = 1;
