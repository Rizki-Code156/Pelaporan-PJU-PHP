-- ============================================
-- DATABASE: Sistem Pelaporan Lampu Jalan Mati
-- Upload ke phpMyAdmin
-- ============================================

CREATE DATABASE IF NOT EXISTS `pju_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pju_system`;

-- Tabel admin
CREATE TABLE `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel teknisi
CREATE TABLE `teknisi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `telepon` VARCHAR(20),
  `email` VARCHAR(100),
  `status` ENUM('aktif','nonaktif') DEFAULT 'aktif',
  `latitude` DECIMAL(10,8) DEFAULT NULL,
  `longitude` DECIMAL(11,8) DEFAULT NULL,
  `last_update` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel laporan
CREATE TABLE `laporan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_pelapor` VARCHAR(100) NOT NULL,
  `telepon_pelapor` VARCHAR(20),
  `alamat_laporan` TEXT NOT NULL,
  `latitude` DECIMAL(10,8) NOT NULL,
  `longitude` DECIMAL(11,8) NOT NULL,
  `deskripsi` TEXT,
  `foto` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('menunggu','diproses','selesai','ditolak') DEFAULT 'menunggu',
  `teknisi_id` INT DEFAULT NULL,
  `catatan_admin` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`teknisi_id`) REFERENCES `teknisi`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Data default admin (password: admin123)
INSERT INTO `admin` (`nama`, `username`, `password`) VALUES
('Administrator', 'admin', '$2y$10$vRbUuTBwPugYwJqmzK1UD.yu5QKr0X6GED2CfE43ZCriaQbfKjhjG');

-- Data contoh teknisi
INSERT INTO `teknisi` (`nama`, `telepon`, `email`, `status`) VALUES
('Budi Santoso', '081234567890', 'budi@pju.id', 'aktif'),
('Agus Wijaya', '082345678901', 'agus@pju.id', 'aktif'),
('Siti Rahayu', '083456789012', 'siti@pju.id', 'aktif');

-- Data contoh laporan
INSERT INTO `laporan` (`nama_pelapor`, `telepon_pelapor`, `alamat_laporan`, `latitude`, `longitude`, `deskripsi`, `status`) VALUES
('Andi Pratama', '081111111111', 'Jl. Sudirman No. 10, Jakarta', -6.2088, 106.8456, 'Lampu jalan mati sudah 3 hari', 'menunggu'),
('Dewi Lestari', '082222222222', 'Jl. Gatot Subroto Km 5', -6.2350, 106.8200, 'Lampu berkedip tidak stabil', 'diproses'),
('Rudi Hermawan', '083333333333', 'Jl. Thamrin No. 25', -6.1944, 106.8229, 'Tiang lampu miring dan mati', 'selesai');
