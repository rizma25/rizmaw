-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping structure for table stokku.barang
CREATE TABLE IF NOT EXISTS `barang` (
  `barang_id` int NOT NULL AUTO_INCREMENT,
  `barang_kode` varchar(50) DEFAULT NULL,
  `barang_kategori` int DEFAULT NULL,
  `barang_nama` varchar(50) DEFAULT NULL,
  `barang_harga_beli` int DEFAULT NULL,
  `barang_harga_jual` int DEFAULT NULL,
  `barang_stok` int NOT NULL DEFAULT '0',
  `barang_stok_minimum` int NOT NULL DEFAULT '5',
  `barang_status` int DEFAULT NULL,
  `barang_gambar` varchar(255) DEFAULT NULL,
  `barang_satuan` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`barang_id`),
  KEY `kategori` (`barang_kategori`),
  CONSTRAINT `kategori` FOREIGN KEY (`barang_kategori`) REFERENCES `kategori` (`kategori_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table stokku.barang: ~5 rows (approximately)
DELETE FROM `barang`;
INSERT INTO `barang` (`barang_id`, `barang_kode`, `barang_kategori`, `barang_nama`, `barang_harga_beli`, `barang_harga_jual`, `barang_stok`, `barang_stok_minimum`, `barang_status`, `barang_gambar`, `barang_satuan`) VALUES
	(38, 'P901', 22, 'sofa minimalis', 1500000, 1800000, 215, 10, 1, 'produk_68a68a96f0a182.82184267.jpeg', NULL),
	(39, 'P902', 23, 'rak buku modern', 500000, 750000, 89, 5, 1, 'produk_68a68b21928705.53944557.jpeg', NULL),
	(40, 'P903', 24, 'lemari pakaian', 1000000, 1550000, 146, 5, 1, 'produk_68a68d2bb8b955.44552314.jpeg', NULL),
	(41, 'P904', 25, 'meja makan kayu jati', 1500000, 2000000, 99, 5, 1, 'produk_68a68f8d31f876.91239760.jpeg', NULL),
	(42, 'P905', 26, 'kursi kafe kayu jati', 400000, 650000, 230, 5, 1, 'produk_68a691e68e8124.91515179.jpeg', NULL);

-- Dumping structure for table stokku.detail_penjualan
CREATE TABLE IF NOT EXISTS `detail_penjualan` (
  `detail_id` int NOT NULL AUTO_INCREMENT,
  `penjualan_id` int NOT NULL,
  `barang_id` int NOT NULL,
  `jumlah` int NOT NULL,
  `harga_saat_transaksi` decimal(10,2) NOT NULL,
  PRIMARY KEY (`detail_id`),
  KEY `penjualan_id` (`penjualan_id`),
  KEY `barang_id` (`barang_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table stokku.detail_penjualan: ~0 rows (approximately)
DELETE FROM `detail_penjualan`;

-- Dumping structure for table stokku.kategori
CREATE TABLE IF NOT EXISTS `kategori` (
  `kategori_id` int NOT NULL AUTO_INCREMENT,
  `kategori_name` varchar(50) DEFAULT NULL,
  `kategori_status` int DEFAULT NULL,
  PRIMARY KEY (`kategori_id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table stokku.kategori: ~5 rows (approximately)
DELETE FROM `kategori`;
INSERT INTO `kategori` (`kategori_id`, `kategori_name`, `kategori_status`) VALUES
	(22, 'sofa minimalis', 1),
	(23, 'rak buku modern', 1),
	(24, 'lemari pakaian', 1),
	(25, 'meja makan kayu jati', 1),
	(26, 'kursi kafe kayu jati', 1);

-- Dumping structure for table stokku.penjualan
CREATE TABLE IF NOT EXISTS `penjualan` (
  `jual_id` int NOT NULL AUTO_INCREMENT,
  `jual_invoice` int DEFAULT NULL,
  `jual_barang` int DEFAULT NULL,
  `jual_harga_satuan` int DEFAULT NULL,
  `jual_qty` int DEFAULT NULL,
  `jual_harga_total` int DEFAULT NULL,
  `jual_tanggal` timestamp NULL DEFAULT NULL,
  `jual_user` int DEFAULT NULL,
  `total_bayar` decimal(10,2) NOT NULL,
  PRIMARY KEY (`jual_id`),
  KEY `barang` (`jual_barang`),
  KEY `user` (`jual_user`),
  CONSTRAINT `barang` FOREIGN KEY (`jual_barang`) REFERENCES `barang` (`barang_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `user` FOREIGN KEY (`jual_user`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table stokku.penjualan: ~10 rows (approximately)
DELETE FROM `penjualan`;
INSERT INTO `penjualan` (`jual_id`, `jual_invoice`, `jual_barang`, `jual_harga_satuan`, `jual_qty`, `jual_harga_total`, `jual_tanggal`, `jual_user`, `total_bayar`) VALUES
	(19, 250821425, 38, 1800000, 1, 1800000, '2025-08-20 20:13:15', 16, 1800000.00),
	(20, 250821723, 38, 1800000, 1, 1800000, '2025-08-20 20:14:06', 16, 4100000.00),
	(21, 250821723, 39, 750000, 1, 750000, '2025-08-20 20:14:06', 16, 4100000.00),
	(22, 250821723, 40, 1550000, 1, 1550000, '2025-08-20 20:14:06', 16, 4100000.00),
	(23, 250821235, 42, 650000, 1, 650000, '2025-08-20 21:05:07', 19, 1400000.00),
	(24, 250821235, 39, 750000, 1, 750000, '2025-08-20 21:05:07', 19, 1400000.00),
	(25, 250821742, 41, 2000000, 1, 2000000, '2025-08-21 04:46:57', 16, 2000000.00),
	(26, 250822666, 42, 650000, 1, 650000, '2025-08-22 08:19:00', 16, 650000.00),
	(27, 250822430, 38, 1800000, 1, 1800000, '2025-08-22 08:40:14', 19, 1800000.00),
	(28, 250822282, 42, 650000, 1, 650000, '2025-08-22 08:58:31', 16, 650000.00);

-- Dumping structure for table stokku.stok
CREATE TABLE IF NOT EXISTS `stok` (
  `stok_id` int NOT NULL AUTO_INCREMENT,
  `stok_barang` int DEFAULT NULL,
  `supplier_id` int DEFAULT NULL,
  `stok_qty` int DEFAULT NULL,
  `stok_transaksi_terakhir` timestamp NULL DEFAULT NULL,
  `stok_status` int DEFAULT NULL,
  `stok_keterangan` varchar(255) DEFAULT NULL,
  `stok_user` int DEFAULT NULL,
  PRIMARY KEY (`stok_id`),
  KEY `stok` (`stok_barang`)
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table stokku.stok: ~59 rows (approximately)
DELETE FROM `stok`;
INSERT INTO `stok` (`stok_id`, `stok_barang`, `supplier_id`, `stok_qty`, `stok_transaksi_terakhir`, `stok_status`, `stok_keterangan`, `stok_user`) VALUES
	(1, 32, NULL, 120, NULL, 1, NULL, NULL),
	(2, 32, NULL, 1, NULL, 2, NULL, NULL),
	(3, 20, NULL, 20, '2025-08-16 08:59:43', 1, NULL, NULL),
	(4, 32, NULL, 1, '2025-08-16 09:30:59', 2, NULL, NULL),
	(5, 20, NULL, 1, '2025-08-19 03:13:57', 2, NULL, NULL),
	(6, 18, NULL, 1, '2025-08-19 04:08:24', 2, NULL, NULL),
	(7, 18, NULL, 1, '2025-08-19 04:20:20', 2, NULL, NULL),
	(8, 33, NULL, 1, '2025-08-19 04:20:35', 2, NULL, NULL),
	(9, 20, NULL, 1, '2025-08-19 04:34:07', 2, NULL, NULL),
	(10, 18, NULL, 1, '2025-08-19 04:34:07', 2, NULL, NULL),
	(11, 30, NULL, 1, '2025-08-19 04:34:07', 2, NULL, NULL),
	(12, 33, NULL, 1, '2025-08-19 04:34:07', 2, NULL, NULL),
	(13, 18, NULL, 1, '2025-08-19 04:56:10', 2, NULL, NULL),
	(14, 30, NULL, 29, '2025-08-19 04:57:34', 1, NULL, NULL),
	(15, 18, NULL, 1, '2025-08-19 04:58:13', 2, NULL, NULL),
	(16, 18, NULL, 1, '2025-08-19 05:06:33', 2, NULL, NULL),
	(17, 33, NULL, 1, '2025-08-19 05:13:47', 2, NULL, NULL),
	(18, 30, NULL, 1, '2025-08-19 09:05:47', 2, NULL, NULL),
	(19, 20, NULL, 1, '2025-08-19 09:05:47', 2, NULL, NULL),
	(20, 20, NULL, 1, '2025-08-20 02:51:14', 2, NULL, NULL),
	(21, 20, NULL, 1, '2025-08-20 02:52:31', 2, NULL, NULL),
	(22, 20, NULL, 1, '2025-08-20 02:57:08', 2, NULL, NULL),
	(23, 33, NULL, 1, '2025-08-20 03:00:13', 2, NULL, NULL),
	(24, 36, NULL, 1, '2025-08-20 03:10:13', 2, NULL, NULL),
	(25, 30, NULL, 1, '2025-08-20 03:18:11', 2, NULL, NULL),
	(26, 30, NULL, 1, '2025-08-20 03:23:12', 2, NULL, NULL),
	(27, 30, NULL, 1, '2025-08-20 03:37:58', 2, NULL, NULL),
	(28, 30, NULL, 1, '2025-08-20 03:52:02', 2, NULL, NULL),
	(29, 30, NULL, 1, '2025-08-20 03:58:20', 2, NULL, NULL),
	(30, 30, NULL, 1, '2025-08-20 07:20:01', 2, NULL, NULL),
	(31, 20, NULL, 1, '2025-08-20 07:20:01', 2, NULL, NULL),
	(32, 33, NULL, 1, '2025-08-20 08:26:09', 2, NULL, NULL),
	(33, 30, NULL, 1, '2025-08-20 08:50:53', 2, NULL, NULL),
	(34, 38, NULL, 35, '2025-08-21 03:00:24', 1, NULL, NULL),
	(35, 39, NULL, 29, '2025-08-21 03:00:39', 1, NULL, NULL),
	(36, 38, NULL, 1, '2025-08-21 03:13:15', 2, NULL, NULL),
	(37, 38, NULL, 1, '2025-08-21 03:14:06', 2, NULL, NULL),
	(38, 39, NULL, 1, '2025-08-21 03:14:06', 2, NULL, NULL),
	(39, 40, NULL, 1, '2025-08-21 03:14:06', 2, NULL, NULL),
	(40, 42, NULL, 1, '2025-08-21 04:05:07', 2, NULL, NULL),
	(41, 39, NULL, 1, '2025-08-21 04:05:07', 2, NULL, NULL),
	(42, 41, NULL, 1, '2025-08-21 04:46:57', 2, NULL, NULL),
	(43, 42, NULL, 47, '2025-08-21 04:47:25', 1, NULL, NULL),
	(44, 40, NULL, 43, '2025-08-21 04:47:44', 1, NULL, NULL),
	(45, 41, NULL, 21, '2025-08-21 04:47:56', 1, NULL, NULL),
	(46, 42, 2, 20, '2025-08-22 01:59:22', 1, NULL, NULL),
	(47, 42, 2, 20, '2025-08-22 01:59:50', 1, NULL, NULL),
	(48, 40, 3, 15, '2025-08-22 02:41:58', 1, NULL, NULL),
	(49, 42, NULL, 1, '2025-08-22 08:19:00', 2, NULL, NULL),
	(50, 38, NULL, 1, '2025-08-22 08:40:15', 2, NULL, NULL),
	(51, 42, NULL, 1, '2025-08-22 08:58:31', 2, NULL, NULL),
	(52, 41, 4, 5, '2025-08-23 03:50:45', 1, NULL, NULL),
	(53, 42, NULL, 7, NULL, 2, 'Stock Opname / Penyesuaian oleh Admin ID: 16', 16),
	(54, 40, NULL, 10, NULL, 2, 'Stock Opname / Penyesuaian oleh Admin ID: 16', 16),
	(55, 42, NULL, 12, NULL, 2, 'Stock Opname / Penyesuaian oleh Admin ID: 16', 16),
	(56, 42, NULL, 25, NULL, 2, 'Stock Opname / Penyesuaian oleh Admin ID: 16', 16),
	(57, 41, NULL, 5, NULL, 2, 'Penyesuaian Stock Opname', 16),
	(58, 39, NULL, 3, NULL, 1, 'Penyesuaian Stock Opname', 16),
	(59, 38, NULL, 3, NULL, 1, 'Penyesuaian Stock Opname', 16);

-- Dumping structure for table stokku.supplier
CREATE TABLE IF NOT EXISTS `supplier` (
  `supplier_id` int NOT NULL AUTO_INCREMENT,
  `supplier_nama` varchar(255) NOT NULL,
  `supplier_telepon` varchar(20) DEFAULT NULL,
  `supplier_alamat` text,
  `supplier_status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`supplier_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table stokku.supplier: ~3 rows (approximately)
DELETE FROM `supplier`;
INSERT INTO `supplier` (`supplier_id`, `supplier_nama`, `supplier_telepon`, `supplier_alamat`, `supplier_status`) VALUES
	(2, 'efa', '08821234567', 'jl.rinjani semarang', 1),
	(3, 'wawan', '0883214567', 'semanggi solo', 1),
	(4, 'juna', '012345678', 'mojolaban semanggi', 1);

-- Dumping structure for table stokku.transaksi
CREATE TABLE IF NOT EXISTS `transaksi` (
  `transaksi_id` int NOT NULL AUTO_INCREMENT,
  `barang_id` int NOT NULL,
  `jumlah` int NOT NULL,
  `tipe` enum('masuk','keluar') NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `waktu_transaksi` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaksi_id`),
  KEY `idx_barang_id` (`barang_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table stokku.transaksi: ~15 rows (approximately)
DELETE FROM `transaksi`;
INSERT INTO `transaksi` (`transaksi_id`, `barang_id`, `jumlah`, `tipe`, `keterangan`, `waktu_transaksi`) VALUES
	(1, 20, 1, 'masuk', 'Penyesuaian Stok (Edit)', '2025-08-15 04:03:23'),
	(2, 29, 140, 'masuk', 'Stok Awal', '2025-08-15 04:04:24'),
	(3, 30, 146, 'masuk', 'Stok Awal', '2025-08-15 13:41:15'),
	(4, 30, 1, 'masuk', 'Penyesuaian Stok (Edit)', '2025-08-15 13:41:37'),
	(8, 33, 154, 'masuk', 'Stok Awal', '2025-08-19 02:38:51'),
	(10, 35, 147, 'masuk', 'Stok Awal', '2025-08-19 03:08:24'),
	(11, 36, 86, 'masuk', 'Stok Awal', '2025-08-20 03:09:40'),
	(12, 37, 98, 'masuk', 'Stok Awal', '2025-08-21 02:38:34'),
	(13, 37, 22, 'masuk', 'Penyesuaian Stok (Edit)', '2025-08-21 02:50:24'),
	(14, 38, 180, 'masuk', 'Stok Awal', '2025-08-21 02:55:19'),
	(15, 39, 59, 'masuk', 'Stok Awal', '2025-08-21 02:57:37'),
	(16, 40, 99, 'masuk', 'Stok Awal', '2025-08-21 03:06:19'),
	(17, 41, 79, 'masuk', 'Stok Awal', '2025-08-21 03:16:29'),
	(18, 42, 187, 'masuk', 'Stok Awal', '2025-08-21 03:26:30'),
	(19, 42, 3, 'masuk', 'Penyesuaian Stok (Edit)', '2025-08-21 03:30:34');

-- Dumping structure for table stokku.users
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `user_username` varchar(50) DEFAULT NULL,
  `user_pass` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `user_role` int DEFAULT NULL,
  `user_status` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table stokku.users: ~3 rows (approximately)
DELETE FROM `users`;
INSERT INTO `users` (`user_id`, `user_username`, `user_pass`, `user_role`, `user_status`, `created_at`) VALUES
	(10, 'rizmaaw', '$2y$10$8SoD0xFBP3qBu7sCrUaKSeJcHTUl0zSSd3uCFRubTLcvBkemRuV0i', 3, 1, '2025-08-09 00:17:25'),
	(16, 'bara', '$2y$10$ch/NiFNySb./6w3bHV3aiObZVfOmW229TyRxqWQRZ.4.QK3dVPrjy', 1, 1, '2025-08-11 23:17:02'),
	(19, 'rara', '$2y$10$79C27DUh7uth.GpLyWmalObOMpSF6ioFBDLRndDbdcgMOLj5uoBMK', 2, 1, '2025-08-15 07:31:05');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
