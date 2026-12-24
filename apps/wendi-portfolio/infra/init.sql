-- =============================================================================
-- MONOLITH HIGH-PERFORMANCE DATABASE INITIALIZATION
-- =============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `monolith_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `monolith_db`;

-- 1. Profiles Table
CREATE TABLE IF NOT EXISTS `profiles` (
    `id` VARCHAR(36) NOT NULL,
    `codename` VARCHAR(64) NOT NULL,
    `title` VARCHAR(128) NOT NULL,
    `doctrine` TEXT NOT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'ACTIVE',
    `location` VARCHAR(64) NOT NULL DEFAULT 'INDONESIA // ARCHIPELAGO',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Competencies Table (Skills / Archive)
CREATE TABLE IF NOT EXISTS `competencies` (
    `id` VARCHAR(36) NOT NULL,
    `category` VARCHAR(64) NOT NULL,
    `designation` VARCHAR(128) NOT NULL,
    `proficiency` INT NOT NULL DEFAULT 90,
    `metadata` JSON NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_category` (`category`),
    INDEX `idx_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Engine Configs Table (Dynamic Shaders & Physics Variables)
CREATE TABLE IF NOT EXISTS `engine_configs` (
    `id` VARCHAR(36) NOT NULL,
    `particle_count` INT NOT NULL DEFAULT 65000,
    `particle_size` FLOAT NOT NULL DEFAULT 1.8,
    `noise_intensity` FLOAT NOT NULL DEFAULT 0.45,
    `camera_damping` FLOAT NOT NULL DEFAULT 0.05,
    `displacement_scale` FLOAT NOT NULL DEFAULT 1.2,
    `gypsum_roughness` FLOAT NOT NULL DEFAULT 0.85,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Transmissions Table (Contact Messages)
CREATE TABLE IF NOT EXISTS `transmissions` (
    `id` VARCHAR(36) NOT NULL,
    `callsign` VARCHAR(64) NOT NULL,
    `vector` VARCHAR(128) NOT NULL,
    `payload` TEXT NOT NULL,
    `ip_origin` VARCHAR(45) NOT NULL,
    `status` VARCHAR(24) NOT NULL DEFAULT 'PENDING',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Admins Table
CREATE TABLE IF NOT EXISTS `admins` (
    `id` VARCHAR(36) NOT NULL,
    `username` VARCHAR(64) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SEED DATA
-- =============================================================================

-- Seed Profile
INSERT INTO `profiles` (`id`, `codename`, `title`, `doctrine`, `status`, `location`)
VALUES (
    'profile-01',
    'WENDI // MONOLITH',
    'PRINCIPAL ARCHITECT & GRAPHICS SYSTEMS SPECIALIST',
    'Perfection in computation is achieved not when there is nothing more to add, but when latency reaches zero and noise becomes pure structure.',
    'ACTIVE // DEPLOYED',
    'JAKARTA // UTC+7'
) ON DUPLICATE KEY UPDATE `updated_at`=NOW();

-- Seed Competencies (The Armory & The Archive)
INSERT INTO `competencies` (`id`, `category`, `designation`, `proficiency`, `metadata`, `sort_order`)
VALUES 
    ('comp-01', 'CORE_ENGINEERING', 'Distributed Systems & Go Fiber Micro-kernels', 98, '{"latency": "< 0.5ms", "protocols": ["gRPC", "HTTP/2", "Raw Sockets"]}', 1),
    ('comp-02', 'CORE_ENGINEERING', 'Memory & Cache Zero-Allocation Pipelines', 95, '{"stack": ["sync.Pool", "Lock-free Cache", "SIMD"]}', 2),
    ('comp-03', 'GRAPHICS_SPATIAL', 'Custom WebGL / GLSL Shaders & Simplex Noise', 94, '{"pipeline": ["Three.js", "R3F", "GLSL Compute"]}', 3),
    ('comp-04', 'GRAPHICS_SPATIAL', 'Point Cloud Reconstruction & Fibonacci Coordinate Lattice', 92, '{"algorithms": ["Fibonacci Sphere", "Ellipsoid Math"]}', 4),
    ('comp-05', 'HARDENING', 'Zero-Trust Defense, Kernel Socket Hardening & Cryptography', 96, '{"crypto": ["Argon2id", "PASETO", "Timing Attack Defense"]}', 5),
    ('comp-06', 'INFRASTRUCTURE', 'Container Virtualization & Minimal Scratch Images', 91, '{"runtime": ["Docker Multi-stage", "Alpine Zero-CVE", "MySQL Tuning"]}', 6)
ON DUPLICATE KEY UPDATE `sort_order`=VALUES(`sort_order`);

-- Seed Engine Configs (Default Dynamic Shader Parameters)
INSERT INTO `engine_configs` (`id`, `particle_count`, `particle_size`, `noise_intensity`, `camera_damping`, `displacement_scale`, `gypsum_roughness`)
VALUES (
    'engine-primary',
    75000,
    1.6,
    0.42,
    0.06,
    1.15,
    0.88
) ON DUPLICATE KEY UPDATE `updated_at`=NOW();

-- Seed Admin User (password: 'WNNDesign@21' hashed with Argon2id)
-- Format: $argon2id$v=19$m=65536,t=3,p=2$salt$hash
INSERT INTO `admins` (`id`, `username`, `password_hash`)
VALUES (
    'admin-01',
    'sup3ru$er',
    '$argon2id$v=19$m=65536,t=3,p=2$bW9ub2xpdGhfc2FsdF8yMDI2$7glX9tTx66d0MFMdrEzHW/fLOZWM4sU7KHtWn9XYsJk'
) ON DUPLICATE KEY UPDATE `username`=VALUES(`username`), `password_hash`=VALUES(`password_hash`);

SET FOREIGN_KEY_CHECKS = 1;
