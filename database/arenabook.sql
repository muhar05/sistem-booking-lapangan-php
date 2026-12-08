-- ============================================================
-- ArenaBook — Sistem Informasi Booking Lapangan
-- Database Schema & Seed Data (MySQL 5.7+ / 8.0+ / MariaDB)
--
-- Cara Import (Shared Hosting cPanel / VPS / Lokal):
-- 1. Buat database terlebih dahulu (misal: arenabook)
-- 2. Pilih database tersebut di phpMyAdmin / MySQL CLI
-- 3. Import file SQL ini
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. Tabel roles (Data Role Pengguna untuk RBAC)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `fields`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `roles`;

CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_roles_name` (`name`),
  UNIQUE KEY `uk_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Tabel permissions (Daftar Hak Akses Sistem untuk RBAC)
-- ------------------------------------------------------------
CREATE TABLE `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module` VARCHAR(50) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_permissions_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Tabel role_permissions (Relasi Many-to-Many Role & Permission)
-- ------------------------------------------------------------
CREATE TABLE `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  KEY `idx_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_role`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rp_permission`
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Tabel users (Data Pengguna / CRUD 3)
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_role`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Tabel fields (Data Lapangan Olahraga / CRUD 1)
-- ------------------------------------------------------------
CREATE TABLE `fields` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `sport_type` VARCHAR(60) NOT NULL,
  `price_per_hour` INT UNSIGNED NOT NULL,
  `status` ENUM('tersedia', 'maintenance') NOT NULL DEFAULT 'tersedia',
  `image_path` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fields_status` (`status`),
  KEY `idx_fields_sport` (`sport_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. Tabel bookings (Data Booking Lapangan / CRUD 2)
-- ------------------------------------------------------------
CREATE TABLE `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `field_id` INT UNSIGNED NOT NULL,
  `booking_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `total_price` INT UNSIGNED NOT NULL,
  `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_bookings_code` (`booking_code`),
  KEY `idx_bookings_user` (`user_id`),
  KEY `idx_bookings_field_date` (`field_id`, `booking_date`),
  KEY `idx_bookings_status` (`status`),
  CONSTRAINT `fk_bookings_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_field`
    FOREIGN KEY (`field_id`) REFERENCES `fields` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA AWAL
-- ============================================================

-- 1. Seed 3 Role Utama
INSERT INTO `roles` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Admin', 'admin', 'Administrator sistem dengan akses penuh termasuk pengelolaan RBAC dan manajemen user.'),
(2, 'Operator', 'operator', 'Petugas lapangan untuk mengelola jadwal booking dan memperbarui status lapangan.'),
(3, 'Customer', 'customer', 'Penyewa lapangan yang dapat melihat lapangan dan mengelola booking miliknya sendiri.');

-- 2. Seed Permissions (Hak Akses Granular)
INSERT INTO `permissions` (`id`, `module`, `name`, `slug`) VALUES
(1,  'Dashboard', 'Lihat Dashboard', 'dashboard.view'),
(2,  'Lapangan',  'Lihat Data Lapangan', 'field.view'),
(3,  'Lapangan',  'Tambah Lapangan', 'field.create'),
(4,  'Lapangan',  'Ubah Data Lapangan', 'field.update'),
(5,  'Lapangan',  'Hapus Lapangan', 'field.delete'),
(6,  'Booking',   'Lihat Semua Booking', 'booking.view_all'),
(7,  'Booking',   'Lihat Booking Sendiri', 'booking.view_own'),
(8,  'Booking',   'Buat Booking Baru', 'booking.create'),
(9,  'Booking',   'Ubah Jadwal & Status Booking', 'booking.update'),
(10, 'Booking',   'Hapus / Batalkan Booking', 'booking.delete'),
(11, 'User',      'Lihat Data User', 'user.view'),
(12, 'User',      'Tambah User', 'user.create'),
(13, 'User',      'Ubah Data User', 'user.update'),
(14, 'User',      'Hapus User', 'user.delete'),
(15, 'RBAC',      'Kelola Role & Hak Akses (RBAC)', 'rbac.manage');

-- 3. Seed Matriks Role - Permission Default
-- Admin (Role 1): Semua permission (1..15)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5),
(1, 6), (1, 7), (1, 8), (1, 9), (1, 10),
(1, 11), (1, 12), (1, 13), (1, 14), (1, 15);

-- Operator (Role 2): Dashboard, Lapangan (view & update), Booking (full)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2, 1), (2, 2), (2, 4),
(2, 6), (2, 7), (2, 8), (2, 9), (2, 10);

-- Customer (Role 3): Dashboard, Lapangan (view), Booking (own view, create, delete pending)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 1), (3, 2),
(3, 7), (3, 8), (3, 10);

-- 4. Seed Akun Demo (Password di-hash dengan bcrypt)
-- Admin    : admin@arenabook.com    / admin123
-- Operator : operator@arenabook.com / operator123
-- Customer : customer@arenabook.com / customer123
INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `phone`, `password`) VALUES
(1, 1, 'Admin ArenaBook', 'admin@arenabook.com', '081200000001', '$2y$10$PUixc/bJE24W3tf.DAN6bOXLFB8oowFwKwyNQlEpQq.3ufq3mhb4K'),
(2, 2, 'Operator Lapangan', 'operator@arenabook.com', '081200000002', '$2y$10$s7CnUF4pusaxHJl93x9SBe6kE9jkx0xDDJ0wmGp6U/nrNgNTSKjZi'),
(3, 3, 'Budi Customer', 'customer@arenabook.com', '081200000003', '$2y$10$QZTuWGaVt0iteW6AgPRa5O6bpg0/BfRXZ6TqXLKV1SHez1QpaJO1.');

-- 5. Seed Contoh Data Lapangan
INSERT INTO `fields` (`id`, `name`, `sport_type`, `price_per_hour`, `status`, `image_path`, `description`) VALUES
(1, 'Lapangan Futsal A (Sintetis)', 'Futsal', 150000, 'tersedia', 'uploads/fields/futsal-a.jpg', 'Rumput sintetis standar FIFA, pencahayaan LED terang, lengkap dengan ruang ganti.'),
(2, 'Lapangan Futsal B (Vinyl)', 'Futsal', 135000, 'tersedia', 'uploads/fields/futsal-b.jpg', 'Lantai vinyl interlocking anti-slip untuk permainan cepat dan nyaman.'),
(3, 'Lapangan Badminton 1', 'Badminton', 65000, 'tersedia', 'uploads/fields/badminton-1.jpg', 'Karpet BWF standar turnamen dengan net resmi dan ventilasi optimal.'),
(4, 'Lapangan Mini Soccer 1', 'Mini Soccer', 450000, 'tersedia', 'uploads/fields/minisoccer-1.jpg', 'Lapangan outdoor 7v7 dengan rumput sintetis premium dan tribun penonton.'),
(5, 'Lapangan Basket Indoor', 'Basket', 200000, 'maintenance', 'uploads/fields/basket-1.jpg', 'Sedang dalam perawatan rutin papan pantul dan lantai kayu.');

-- 6. Seed Contoh Data Booking
INSERT INTO `bookings` (`id`, `booking_code`, `user_id`, `field_id`, `booking_date`, `start_time`, `end_time`, `total_price`, `status`, `notes`) VALUES
(1, 'AB-20261122-001', 3, 1, CURDATE(), '18:00:00', '20:00:00', 300000, 'confirmed', 'Latihan rutin tim futsal kampus.'),
(2, 'AB-20261123-002', 3, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '19:00:00', '21:00:00', 130000, 'pending', 'Main ganda putra.'),
(3, 'AB-20261120-003', 3, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '16:00:00', '17:00:00', 135000, 'completed', 'Sparring sore.');

SET FOREIGN_KEY_CHECKS = 1;
