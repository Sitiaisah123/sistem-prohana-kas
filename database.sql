-- ============================================================================
-- SIAP Kas — Sistem Informasi Akuntansi Penerimaan & Pengeluaran Kas
-- UMKM Sepatu Prohana
-- ----------------------------------------------------------------------------
-- File ini dapat diimpor melalui phpMyAdmin (tab Import) pada XAMPP.
-- Struktur tabel, akun administrator, profil usaha, dan foto produk awal
-- sudah disertakan. Beberapa transaksi contoh juga disertakan agar grafik
-- dashboard langsung terlihat.
--
-- Akun administrator bawaan:
--   Username : admin
--   Password : admin123
--   (Segera ganti password setelah aplikasi digunakan.)
--
-- Catatan: file ini menggunakan CREATE TABLE IF NOT EXISTS dan INSERT yang
-- aman dijalankan ulang, sehingga data yang sudah ada tidak terhapus.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;



-- ----------------------------------------------------------------------------
-- Tabel pengguna (administrator)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin') NOT NULL DEFAULT 'admin',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel transaksi kas
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaksi` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nomor_transaksi` VARCHAR(30) NOT NULL,
    `tanggal` DATE NOT NULL,
    `jenis` ENUM('penerimaan','pengeluaran') NOT NULL,
    `keterangan` VARCHAR(255) NOT NULL,
    `nominal` DECIMAL(15,2) NOT NULL,
    `nota` VARCHAR(255) DEFAULT NULL,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_transaksi_nomor` (`nomor_transaksi`),
    KEY `idx_transaksi_tanggal` (`tanggal`),
    KEY `idx_transaksi_jenis` (`jenis`),
    CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel profil usaha
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `profil_usaha` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_usaha` VARCHAR(150) NOT NULL,
    `deskripsi` TEXT DEFAULT NULL,
    `alamat` VARCHAR(255) DEFAULT NULL,
    `telepon` VARCHAR(30) DEFAULT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `instagram` VARCHAR(100) DEFAULT NULL,
    `logo` VARCHAR(255) DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel galeri foto produk
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `foto_produk` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `file` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(150) DEFAULT NULL,
    `urutan` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Akun administrator bawaan (admin / admin123)
-- Hash dibuat dengan password_hash() PHP, algoritma bcrypt.
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `users` (`id`, `nama`, `username`, `password`, `role`) VALUES
(1, 'Administrator', 'admin', '$2y$10$yozDyqnnsoeeN679KPW2feXVnGors3sPx7ac.6oOu38Hm9bXGbobO', 'admin');

-- ----------------------------------------------------------------------------
-- Profil usaha awal
-- ----------------------------------------------------------------------------
INSERT INTO `profil_usaha` (`nama_usaha`, `deskripsi`, `alamat`, `telepon`, `email`, `instagram`, `logo`)
SELECT
    'Sepatu Prohana',
    'Sepatu Prohana adalah UMKM pembuat sepatu handmade yang berdiri sejak 2016. Kami menghadirkan sepatu kulit berkualitas dengan jahitan rapi, material pilihan, dan desain yang nyaman digunakan sehari-hari.\n\nSetiap pasang sepatu dikerjakan oleh pengrajin lokal dengan penuh ketelitian, mulai dari pemilihan kulit, pemotongan pola, perakitan sol, hingga penyelesaian akhir. Kami melayani pembelian langsung, pesanan custom, dan pengiriman ke seluruh Indonesia.',
    'Jl. Raya Prohana No. 18, Kel. Sukamaju, Kec. Cibiru, Bandung, Jawa Barat 40615',
    '0812-3456-7890',
    'halo@sepatuprohana.id',
    '@sepatuprohana',
    'logo-prohana.png'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `profil_usaha`);

-- ----------------------------------------------------------------------------
-- Foto produk awal
-- ----------------------------------------------------------------------------
INSERT INTO `foto_produk` (`file`, `caption`, `urutan`)
SELECT 'produk-1.jpg', 'Sepatu Monk Strap Kulit', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `foto_produk` WHERE `file` = 'produk-1.jpg');

INSERT INTO `foto_produk` (`file`, `caption`, `urutan`)
SELECT 'produk-2.jpg', 'Derby Kulit Cokelat', 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `foto_produk` WHERE `file` = 'produk-2.jpg');

INSERT INTO `foto_produk` (`file`, `caption`, `urutan`)
SELECT 'produk-3.jpg', 'Boot Kulit Premium', 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `foto_produk` WHERE `file` = 'produk-3.jpg');

INSERT INTO `foto_produk` (`file`, `caption`, `urutan`)
SELECT 'produk-4.jpg', 'Boot Wanita Elegan', 4 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `foto_produk` WHERE `file` = 'produk-4.jpg');

-- ----------------------------------------------------------------------------
-- Transaksi contoh (tanggal relatif terhadap hari impor, agar grafik terisi)
-- Nomor transaksi mengikuti format KM-YYYYMMDD-0001 / KK-YYYYMMDD-0001.
-- ----------------------------------------------------------------------------
SET @admin_id = (SELECT `id` FROM `users` ORDER BY `id` ASC LIMIT 1);

INSERT IGNORE INTO `transaksi`
    (`nomor_transaksi`, `tanggal`, `jenis`, `keterangan`, `nominal`, `nota`, `user_id`)
VALUES
(CONCAT('KM-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'penerimaan', 'Penjualan sepatu kulit pria premium', 4500000.00, NULL, @admin_id),

(CONCAT('KK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'pengeluaran', 'Pembelian kulit sapi premium', 1900000.00, NULL, @admin_id),

(CONCAT('KM-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 8 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'penerimaan', 'Penjualan sneakers wanita koleksi terbaru', 3200000.00, NULL, @admin_id),

(CONCAT('KK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 11 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'pengeluaran', 'Gaji pengrajin sepatu', 1750000.00, NULL, @admin_id),

(CONCAT('KM-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 16 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'penerimaan', 'Pelunasan pesanan sepatu custom', 2700000.00, NULL, @admin_id),

(CONCAT('KK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 23 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 23 DAY), 'pengeluaran', 'Pembelian sol karet dan lem', 850000.00, NULL, @admin_id),

(CONCAT('KM-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 35 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 35 DAY), 'penerimaan', 'Penjualan melalui marketplace', 2400000.00, NULL, @admin_id),

(CONCAT('KK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 41 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 41 DAY), 'pengeluaran', 'Sewa workshop bulanan', 1200000.00, NULL, @admin_id),

(CONCAT('KM-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 52 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 52 DAY), 'penerimaan', 'Penjualan loafer kulit handmade', 3600000.00, NULL, @admin_id),

(CONCAT('KK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 58 DAY), '%Y%m%d'), '-0001'),
 DATE_SUB(CURDATE(), INTERVAL 58 DAY), 'pengeluaran', 'Biaya iklan marketplace', 300000.00, NULL, @admin_id);

SET FOREIGN_KEY_CHECKS = 1;

-- Selesai. Silakan masuk melalui login.php dengan akun admin / admin123.
