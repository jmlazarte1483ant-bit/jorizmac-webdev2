-- ============================================================
-- JorizMac Extreme Internet Cafe
-- MySQL / MariaDB schema for SHARED HOSTING (cPanel / InfinityFree)
--
-- Use this file when your host already created the database for you.
-- It does NOT run CREATE DATABASE or USE, so it will not fail on hosts
-- that restrict those statements.
--
-- Steps:
--   1. Create a database in your host's control panel (cPanel -> MySQL Databases).
--   2. Open phpMyAdmin for that database.
--   3. Import this file.
--   4. Edit config/config.php with the host's DB name, user and password.
--
-- Default admin login (change it after first login):
--   username: admin
--   password: admin123
-- ============================================================

-- ------------------------------------------------------------
-- Accounts: players and admins
-- status: pending -> active (approved) / rejected / expired
--         active  -> banned / active
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`            VARCHAR(30) NOT NULL,
  `password_hash`       VARCHAR(255) NOT NULL,
  `role`                ENUM('player','admin') NOT NULL DEFAULT 'player',
  `status`              ENUM('pending','active','banned','rejected','expired') NOT NULL DEFAULT 'pending',
  `balance`             DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `approval_expires_at` DATETIME NULL DEFAULT NULL,
  `approved_at`         DATETIME NULL DEFAULT NULL,
  `approved_by`         INT UNSIGNED NULL DEFAULT NULL,
  `rejected_at`         DATETIME NULL DEFAULT NULL,
  `rejected_by`         INT UNSIGNED NULL DEFAULT NULL,
  `rejection_reason`    VARCHAR(255) NULL DEFAULT NULL,
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login_at`       DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_pending_expiry` (`status`, `approval_expires_at`),
  CONSTRAINT `fk_users_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Computer stations 1-30 regular, 31-50 VIP
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pcs` (
  `id`         TINYINT UNSIGNED NOT NULL,
  `area`       ENUM('regular','vip') NOT NULL,
  `rate`       DECIMAL(6,2) NOT NULL,
  `status`     ENUM('available','busy','maintenance','off') NOT NULL DEFAULT 'available',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Reservations (1 hour per booking)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reservations` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `pc_id`      TINYINT UNSIGNED NOT NULL,
  `rate`       DECIMAL(6,2) NOT NULL,
  `hours`      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `starts_at`  DATETIME NOT NULL,
  `ends_at`    DATETIME NOT NULL,
  `status`     ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_res_user` (`user_id`, `status`),
  KEY `idx_res_pc` (`pc_id`, `status`, `ends_at`),
  KEY `idx_res_ends` (`status`, `ends_at`),
  CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_pc` FOREIGN KEY (`pc_id`) REFERENCES `pcs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Top up history (GCash / PayMaya demo payments)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `topups` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `amount`     DECIMAL(10,2) NOT NULL,
  `method`     ENUM('gcash','maya') NOT NULL,
  `reference`  VARCHAR(20) NOT NULL,
  `status`     ENUM('completed','failed') NOT NULL DEFAULT 'completed',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_topups_reference` (`reference`),
  KEY `idx_topups_user` (`user_id`, `created_at`),
  CONSTRAINT `fk_topups_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Seed the first administrator (admin / admin123)
-- ------------------------------------------------------------
INSERT IGNORE INTO `users`
  (`username`, `password_hash`, `role`, `status`, `balance`, `created_at`)
VALUES
  ('admin', '$2y$10$a6SIT1B43a4FOt.Wd99SHuAZ5ThJl5RgoT5DdMuawnuFCylV9q7DS', 'admin', 'active', 0.00, NOW());

-- ------------------------------------------------------------
-- Seed 50 computer stations
-- ------------------------------------------------------------
INSERT IGNORE INTO `pcs` (`id`, `area`, `rate`, `status`) VALUES
  (1, 'regular', 20.00, 'available'),
  (2, 'regular', 20.00, 'available'),
  (3, 'regular', 20.00, 'available'),
  (4, 'regular', 20.00, 'available'),
  (5, 'regular', 20.00, 'available'),
  (6, 'regular', 20.00, 'available'),
  (7, 'regular', 20.00, 'available'),
  (8, 'regular', 20.00, 'available'),
  (9, 'regular', 20.00, 'available'),
  (10, 'regular', 20.00, 'available'),
  (11, 'regular', 20.00, 'available'),
  (12, 'regular', 20.00, 'available'),
  (13, 'regular', 20.00, 'available'),
  (14, 'regular', 20.00, 'available'),
  (15, 'regular', 20.00, 'available'),
  (16, 'regular', 20.00, 'available'),
  (17, 'regular', 20.00, 'available'),
  (18, 'regular', 20.00, 'available'),
  (19, 'regular', 20.00, 'available'),
  (20, 'regular', 20.00, 'available'),
  (21, 'regular', 20.00, 'available'),
  (22, 'regular', 20.00, 'available'),
  (23, 'regular', 20.00, 'available'),
  (24, 'regular', 20.00, 'available'),
  (25, 'regular', 20.00, 'available'),
  (26, 'regular', 20.00, 'available'),
  (27, 'regular', 20.00, 'available'),
  (28, 'regular', 20.00, 'available'),
  (29, 'regular', 20.00, 'available'),
  (30, 'regular', 20.00, 'available'),
  (31, 'vip', 30.00, 'available'),
  (32, 'vip', 30.00, 'available'),
  (33, 'vip', 30.00, 'available'),
  (34, 'vip', 30.00, 'available'),
  (35, 'vip', 30.00, 'available'),
  (36, 'vip', 30.00, 'available'),
  (37, 'vip', 30.00, 'available'),
  (38, 'vip', 30.00, 'available'),
  (39, 'vip', 30.00, 'available'),
  (40, 'vip', 30.00, 'available'),
  (41, 'vip', 30.00, 'available'),
  (42, 'vip', 30.00, 'available'),
  (43, 'vip', 30.00, 'available'),
  (44, 'vip', 30.00, 'available'),
  (45, 'vip', 30.00, 'available'),
  (46, 'vip', 30.00, 'available'),
  (47, 'vip', 30.00, 'available'),
  (48, 'vip', 30.00, 'available'),
  (49, 'vip', 30.00, 'available'),
  (50, 'vip', 30.00, 'available');
