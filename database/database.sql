-- Database: `perpus_api`
CREATE DATABASE IF NOT EXISTS `perpus_api` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `perpus_api`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `admins`;

-- Tabel admins
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel books (dilengkapi kolom sampul)
CREATE TABLE `books` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_buku` VARCHAR(25) NOT NULL,
  `judul` VARCHAR(200) NOT NULL,
  `penulis` VARCHAR(120) NOT NULL,
  `kategori` VARCHAR(80) NOT NULL,
  `tahun_terbit` YEAR NOT NULL,
  `penerbit` VARCHAR(120) NOT NULL,
  `sampul` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_books_kode_buku` (`kode_buku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Akun Admin Awal (Username: admin | Password: password)
INSERT INTO `admins` (`username`, `nama_lengkap`, `password`) VALUES
('admin', 'Administrator Perpustakaan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- 12 Data Buku Awal beserta Sampul
INSERT INTO `books` (`kode_buku`, `judul`, `penulis`, `kategori`, `tahun_terbit`, `penerbit`, `sampul`) VALUES
('BK-001', 'Pemrograman Web Modern dengan PHP 8 & MySQL', 'Budi Raharjo', 'Teknologi Informasi', 2024, 'Informatika Bandung', 'bk001.jpg'),
('BK-002', 'Algoritma dan Struktur Data Komprehensif', 'Rinaldi Munir', 'Ilmu Komputer', 2023, 'Informatika Bandung', 'bk002.jpg'),
('BK-003', 'Laskar Pelangi', 'Andrea Hirata', 'Sastra & Fiksi', 2005, 'Bentang Pustaka', 'bk003.jpg'),
('BK-004', 'Bumi Manusia', 'Pramoedya Ananta Toer', 'Sastra Klasik', 2005, 'Lentera Dipantara', 'bk004.jpg'),
('BK-005', 'Filosofi Teras: Filsafat Yunani-Romawi Kuno', 'Henry Manampiring', 'Pengembangan Diri', 2019, 'Kompas Penerbit Buku', 'bk005.jpg'),
('BK-006', 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', 'Rekayasa Perangkat Lunak', 2008, 'Prentice Hall', 'bk006.jpg'),
('BK-007', 'Sistem Basis Data Relasional & SQL', 'Abdul Kadir', 'Teknologi Informasi', 2022, 'Andi Publisher', 'bk007.jpg'),
('BK-008', 'Sejarah Nusantara yang Disembunyikan', 'Fatimah Azzahra', 'Sejarah & Budaya', 2021, 'Anak Hebat Indonesia', 'bk008.jpg'),
('BK-009', 'Kecerdasan Buatan & Pembelajaran Mesin Dasar', 'Suyanto', 'Ilmu Komputer', 2025, 'Informatika Bandung', 'bk009.jpg'),
('BK-010', 'Negeri 5 Menara', 'Ahmad Fuadi', 'Sastra & Fiksi', 2009, 'Gramedia Pustaka Utama', 'bk010.jpg'),
('BK-011', 'Jaringan Komputer dan Keamanan Siber', 'Onno W. Purbo', 'Teknologi Informasi', 2024, 'Andi Publisher', 'bk011.jpg'),
('BK-012', 'Atomic Habits: Perubahan Kecil yang Memberikan Hasil Luar Biasa', 'James Clear', 'Pengembangan Diri', 2019, 'Gramedia Pustaka Utama', 'bk012.jpg');
