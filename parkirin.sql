-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 12, 2026 at 07:25 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `parkirin`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_area_parkir`
--

CREATE TABLE `tb_area_parkir` (
  `id_area` int(11) NOT NULL,
  `nama_area` varchar(50) DEFAULT NULL,
  `kapasitas` int(5) DEFAULT NULL,
  `terisi` int(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_area_parkir`
--

INSERT INTO `tb_area_parkir` (`id_area`, `nama_area`, `kapasitas`, `terisi`) VALUES
(2, 'Area A1', 10, 1),
(3, 'Area A2(Mobil)', 10, 0),
(4, 'Area A3(Mobil)', 10, 0);

-- --------------------------------------------------------

--
-- Table structure for table `tb_kendaraan`
--

CREATE TABLE `tb_kendaraan` (
  `id_kendaraan` int(11) NOT NULL,
  `plat_nomor` varchar(15) DEFAULT NULL,
  `jenis_kendaraan` varchar(20) DEFAULT NULL,
  `warna` varchar(20) DEFAULT NULL,
  `pemilik` varchar(100) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_kendaraan`
--

INSERT INTO `tb_kendaraan` (`id_kendaraan`, `plat_nomor`, `jenis_kendaraan`, `warna`, `pemilik`, `id_user`) VALUES
(1, 'F 123', 'Motor', '', '', NULL),
(2, 'F 123', 'Motor', '', '', NULL),
(3, 'F 123', 'Motor', '', '', NULL),
(4, '22222', 'Motor', '', '', NULL),
(5, '9999', 'Motor', '', '', NULL),
(6, '211', 'Motor', '', '', NULL),
(7, '322', 'Motor', '', '', NULL),
(8, '222', 'Motor', '', '', NULL),
(9, '5433a', 'Motor', '', '', NULL),
(10, '22222', 'Motor', '', '', NULL),
(11, '221', 'Motor', '', '', NULL),
(12, '21111', 'Motor', '', '', NULL),
(13, '21111', 'Motor', '', '', NULL),
(14, '21111', 'Motor', '', '', NULL),
(15, '211112', 'Motor', '', '', NULL),
(16, '21111', 'Motor', '', '', NULL),
(17, '43', 'Motor', '', '', NULL),
(18, '21111', 'Motor', '', '', NULL),
(19, '21111', 'Motor', '', '', NULL),
(20, '89', 'Motor', '', '', NULL),
(21, '21111', 'Motor', 'hitam', 'marlik', NULL),
(22, '211112', 'Motor', 'hitam', '', NULL),
(23, '21111', 'Motor', '', '', NULL),
(24, '45666', 'Motor', '', '', NULL),
(25, '45666', 'Motor', '', '', NULL),
(26, '2222', 'Motor', '', '', NULL),
(27, '1222', 'Motor', '', '', NULL),
(30, '22222', 'Motor', '', '', NULL),
(31, '22222', 'Motor', '', '', NULL),
(32, '5433', 'motor', '', NULL, NULL),
(33, 'b 1 nc', 'mobil', '', NULL, NULL),
(34, '22222', 'motor', '', NULL, NULL),
(35, '45666', 'mobil', '', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tb_log_aktivitas`
--

CREATE TABLE `tb_log_aktivitas` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(100) DEFAULT NULL,
  `waktu_aktivitas` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_log_aktivitas`
--

INSERT INTO `tb_log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `waktu_aktivitas`) VALUES
(1, 1, 'Menghapus user ID: 4', NULL),
(2, 2, 'Input kendaraan BK 1945 ML', NULL),
(3, 2, 'Input kendaraan BK 1107 LAB', NULL),
(4, 2, 'Masuk Kendaraan: BK 1945 ML', NULL),
(5, 2, 'Masuk Kendaraan: BK 1945 ML', NULL),
(6, 2, 'Masuk Kendaraan: BK 1945 ML', '2026-01-25 02:37:53'),
(7, 2, 'Masuk: BK 1945 ML', '2026-01-25 02:47:49'),
(8, 2, 'Keluar ID: 6', '2026-01-25 02:58:17'),
(9, 2, 'Masuk: BK 1107 LAB', '2026-01-25 02:58:54'),
(10, 1, 'Masuk ID Kendaraan: 3', '2026-02-03 22:03:56'),
(11, 1, 'Keluar Scan: 0', '2026-02-03 22:11:07'),
(12, 1, 'Masuk ID: 2', '2026-02-03 22:12:04'),
(13, 1, 'Keluar ID: 2', '2026-02-03 22:13:54'),
(14, 1, 'Masuk ID: 3', '2026-02-03 22:16:14'),
(15, 1, 'Keluar Scan: 7KAJ7C9MZW', '2026-02-03 22:24:13'),
(16, 1, 'Masuk ID: 4', '2026-02-03 22:28:41'),
(17, 1, 'Keluar Scan: VM3UIRM1CK', '2026-02-03 22:28:59'),
(18, 1, 'Masuk ID: 5', '2026-02-03 22:36:08'),
(19, 1, 'Keluar Scan/Upload: H7OHXO4XWW', '2026-02-03 22:52:47'),
(20, 1, 'Masuk ID: 6', '2026-02-03 23:19:46'),
(21, 1, 'Keluar Scan/Upload: 88J3Z98EHY', '2026-02-03 23:20:10'),
(22, 1, 'Masuk ID: 7', '2026-02-03 23:32:25'),
(23, 1, 'Masuk ID: 8', '2026-02-03 23:32:44'),
(24, 1, 'Keluar Scan/Upload: SDLJYQ3QZB', '2026-02-03 23:33:29'),
(25, 1, 'Keluar Scan/Upload: DBV2XZMOVC', '2026-02-03 23:33:47'),
(26, 1, 'Masuk ID: 9', '2026-02-03 23:34:01'),
(27, 1, 'Masuk ID: 10', '2026-02-04 08:26:43'),
(28, 1, 'Keluar Scan: JULKG3ZNW6', '2026-02-04 09:50:26'),
(29, 1, 'Keluar Scan: F4YWKECL28', '2026-02-04 09:51:15'),
(30, 1, 'Masuk ID: 11', '2026-02-04 09:56:46'),
(31, 1, 'Keluar Scan: F0UM7ENN5E', '2026-02-04 10:13:06'),
(32, 1, 'Masuk ID: 12', '2026-02-04 10:14:16'),
(33, 1, 'Keluar Scan: GDFPU55WKO', '2026-02-04 10:15:14'),
(34, 1, 'Masuk ID: 13', '2026-02-04 10:18:28'),
(35, 1, 'Masuk ID: 14', '2026-02-04 10:27:22'),
(36, 1, 'Keluar Scan: Z1QB2U14B3', '2026-02-04 10:28:09'),
(37, 1, 'Masuk ID: 15', '2026-02-04 10:56:36'),
(38, 1, 'Masuk ID: 16', '2026-02-04 11:01:59'),
(39, 1, 'Keluar Scan: KTGFU57O40', '2026-02-04 11:02:57'),
(40, 1, 'Keluar Scan: RDSBT0K1HH', '2026-02-04 11:03:10'),
(41, 1, 'Masuk ID: 17', '2026-02-04 11:35:45'),
(42, 1, 'Masuk ID: 18', '2026-02-04 11:36:11'),
(43, 1, 'Keluar Scan: 6EUF1Y2GLG', '2026-02-04 11:36:37'),
(44, 1, 'Keluar Scan: JB4K9IQ49G', '2026-02-04 11:36:55'),
(45, 1, 'Keluar Scan: XQOWJGRN2X', '2026-02-04 11:37:40'),
(46, 2, 'Masuk ID: 19', '2026-02-04 11:39:02'),
(47, 2, 'Masuk ID: 20', '2026-02-04 12:08:10'),
(48, 2, 'Masuk ID: 21', '2026-02-04 12:08:52'),
(49, 2, 'Keluar Scan: 12FTBIPK6Q', '2026-02-04 12:09:18'),
(50, 2, 'Keluar Scan: YD69L5QC5A', '2026-02-04 12:10:01'),
(51, 2, 'Keluar Scan: 17MT0JKVZU', '2026-02-04 12:10:44'),
(52, 2, 'Masuk ID: 22', '2026-02-04 14:12:29'),
(53, 1, 'Keluar Scan: QI85Y0PD9E', '2026-02-04 14:31:45'),
(54, 1, 'Masuk ID: 23', '2026-02-04 14:32:13'),
(55, 1, 'Keluar Scan: NOWS8YQ370', '2026-02-04 14:32:38'),
(56, 1, 'Masuk ID: 24', '2026-02-04 14:41:04'),
(57, 1, 'Keluar Scan: DMWQ12HUZ0', '2026-02-04 14:41:32'),
(58, 1, 'Masuk ID: 25', '2026-02-04 14:41:56'),
(59, 1, 'Masuk ID: 26', '2026-02-04 15:19:58'),
(60, 1, 'Masuk ID: 27', '2026-02-04 15:20:02'),
(61, 1, 'Keluar Scan: 02CYE4DFWN', '2026-02-04 15:26:57'),
(62, 1, 'Masuk ID: 28', '2026-02-04 15:29:10'),
(63, 1, 'Masuk ID: 29', '2026-02-04 15:34:20'),
(64, 1, 'Keluar Scan: KY79XCR12I', '2026-02-04 15:34:45'),
(65, 1, 'Keluar Scan: CD0L92N736', '2026-02-04 22:14:45'),
(66, 1, 'Masuk ID: 30', '2026-02-05 12:06:43'),
(67, 1, 'Keluar Scan: 62NYCQE9G1', '2026-02-05 12:07:17'),
(68, 1, 'Masuk ID: 31', '2026-02-05 14:48:51'),
(69, 1, 'Keluar Scan: S04SVA5QNJ', '2026-02-05 14:50:35'),
(70, 1, 'Masuk ID: 32', '2026-02-05 15:02:53'),
(71, 1, 'Keluar Scan: UVX3CO7K8O', '2026-02-05 17:10:20'),
(72, 1, 'Masuk ID: 33', '2026-02-05 17:25:23');

-- --------------------------------------------------------

--
-- Table structure for table `tb_tarif`
--

CREATE TABLE `tb_tarif` (
  `id_tarif` int(11) NOT NULL,
  `jenis_kendaraan` enum('motor','mobil','lainnya','') DEFAULT NULL,
  `tarif_per_jam` decimal(10,0) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_tarif`
--

INSERT INTO `tb_tarif` (`id_tarif`, `jenis_kendaraan`, `tarif_per_jam`) VALUES
(13, 'mobil', 5000),
(14, 'motor', 500000);

-- --------------------------------------------------------

--
-- Table structure for table `tb_transaksi`
--

CREATE TABLE `tb_transaksi` (
  `id_parkir` int(11) NOT NULL,
  `id_kendaraan` int(11) DEFAULT NULL,
  `waktu_masuk` datetime DEFAULT NULL,
  `waktu_keluar` datetime DEFAULT NULL,
  `id_tarif` int(11) DEFAULT NULL,
  `durasi_jam` int(5) DEFAULT NULL,
  `biaya_total` decimal(10,0) DEFAULT NULL,
  `status` enum('masuk','keluar','') DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_area` int(11) DEFAULT NULL,
  `kode_parkir` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_transaksi`
--

INSERT INTO `tb_transaksi` (`id_parkir`, `id_kendaraan`, `waktu_masuk`, `waktu_keluar`, `id_tarif`, `durasi_jam`, `biaya_total`, `status`, `id_user`, `id_area`, `kode_parkir`) VALUES
(1, 3, '2026-02-03 22:03:56', '2026-02-03 22:11:07', 14, 1, 5000, 'keluar', NULL, 2, '0'),
(2, 4, '2026-02-03 22:12:04', '2026-02-03 22:13:54', 14, 1, 5000, 'keluar', NULL, 2, '0'),
(3, 5, '2026-02-03 22:16:14', '2026-02-03 22:24:13', 14, 1, 5000, 'keluar', NULL, 2, '7KAJ7C9MZW'),
(4, 6, '2026-02-03 22:28:41', '2026-02-03 22:28:59', 14, 1, 5000, 'keluar', NULL, 2, 'VM3UIRM1CK'),
(5, 7, '2026-02-03 22:36:08', '2026-02-03 22:52:47', 14, 1, 5000, 'keluar', NULL, 2, 'H7OHXO4XWW'),
(6, 8, '2026-02-03 23:19:46', '2026-02-03 23:20:10', 14, 1, 5000, 'keluar', NULL, 2, '88J3Z98EHY'),
(7, 9, '2026-02-03 23:32:25', '2026-02-03 23:33:47', 14, 1, 5000, 'keluar', NULL, 3, 'DBV2XZMOVC'),
(8, 10, '2026-02-03 23:32:44', '2026-02-03 23:33:29', 14, 1, 5000, 'keluar', NULL, 2, 'SDLJYQ3QZB'),
(9, 11, '2026-02-03 23:34:01', '2026-02-04 09:51:15', 14, 11, 55000, 'keluar', NULL, 2, 'F4YWKECL28'),
(10, 12, '2026-02-04 08:26:43', '2026-02-04 09:50:26', 14, 2, 10000, 'keluar', NULL, 2, 'JULKG3ZNW6'),
(11, 13, '2026-02-04 09:56:46', '2026-02-04 10:13:06', 14, 1, 5000, 'keluar', NULL, 2, 'F0UM7ENN5E'),
(12, 14, '2026-02-04 10:14:16', '2026-02-04 10:15:14', 14, 1, 5000, 'keluar', NULL, 2, 'GDFPU55WKO'),
(13, 15, '2026-02-04 10:18:28', '2026-02-04 10:28:09', 14, 1, 5000, 'keluar', NULL, 2, 'Z1QB2U14B3'),
(14, 16, '2026-02-04 10:27:22', '2026-02-04 11:37:39', 14, 2, 10000, 'keluar', NULL, 3, 'XQOWJGRN2X'),
(15, 17, '2026-02-04 10:56:36', '2026-02-04 11:02:57', 14, 1, 5000, 'keluar', NULL, 2, 'KTGFU57O40'),
(16, 18, '2026-02-04 11:01:59', '2026-02-04 11:03:09', 14, 1, 5000, 'keluar', NULL, 4, 'RDSBT0K1HH'),
(17, 19, '2026-02-04 11:35:45', '2026-02-04 11:36:55', 14, 1, 5000, 'keluar', NULL, 4, 'JB4K9IQ49G'),
(18, 20, '2026-02-04 11:36:11', '2026-02-04 11:36:37', 14, 1, 5000, 'keluar', NULL, 2, '6EUF1Y2GLG'),
(19, 21, '2026-02-04 11:39:02', '2026-02-04 12:10:44', 14, 1, 5000, 'keluar', NULL, 2, '17MT0JKVZU'),
(20, 22, '2026-02-04 12:08:10', '2026-02-04 12:10:01', 14, 1, 5000, 'keluar', NULL, 3, 'YD69L5QC5A'),
(21, 23, '2026-02-04 12:08:52', '2026-02-04 12:09:18', 14, 1, 5000, 'keluar', NULL, 4, '12FTBIPK6Q'),
(22, 24, '2026-02-04 14:12:29', '2026-02-04 14:31:45', 14, 1, 5000, 'keluar', NULL, 2, 'QI85Y0PD9E'),
(23, 25, '2026-02-04 14:32:13', '2026-02-04 14:32:38', 14, 1, 5000, 'keluar', NULL, 3, 'NOWS8YQ370'),
(24, 26, '2026-02-04 14:41:04', '2026-02-04 14:41:32', 14, 1, 5000, 'keluar', NULL, 2, 'DMWQ12HUZ0'),
(25, 27, '2026-02-04 14:41:56', '2026-02-04 15:26:57', 14, 1, 5000, 'keluar', NULL, 2, '02CYE4DFWN'),
(28, 30, '2026-02-04 15:29:10', '2026-02-04 22:14:45', 14, 7, 3500000, 'keluar', NULL, 2, 'CD0L92N736'),
(29, 31, '2026-02-04 15:34:20', '2026-02-04 15:34:45', 14, 1, 500000, 'keluar', NULL, 2, 'KY79XCR12I'),
(30, 32, '2026-02-05 12:06:43', '2026-02-05 12:07:17', 14, 1, 500000, 'keluar', NULL, 2, '62NYCQE9G1'),
(31, 33, '2026-02-05 14:48:51', '2026-02-05 14:50:35', 13, 1, 5000, 'keluar', NULL, 3, 'S04SVA5QNJ'),
(32, 34, '2026-02-05 15:02:53', '2026-02-05 17:10:20', 14, 3, 1500000, 'keluar', NULL, 2, 'UVX3CO7K8O'),
(33, 35, '2026-02-05 17:25:23', NULL, 13, NULL, NULL, 'masuk', NULL, 2, 'ZKZDUSJT9A');

-- --------------------------------------------------------

--
-- Table structure for table `tb_user`
--

CREATE TABLE `tb_user` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(50) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(100) DEFAULT NULL,
  `role` enum('admin','petugas','owner','') DEFAULT NULL,
  `status_aktif` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_user`
--

INSERT INTO `tb_user` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`) VALUES
(1, 'Administrator Sistem', 'admin', '12345', 'admin', 1),
(2, 'Petugas Lapangan', 'petugas', '12345', 'petugas', 1),
(3, 'Pemilik Parkir', 'owner', '12345', 'owner', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_area_parkir`
--
ALTER TABLE `tb_area_parkir`
  ADD PRIMARY KEY (`id_area`);

--
-- Indexes for table `tb_kendaraan`
--
ALTER TABLE `tb_kendaraan`
  ADD PRIMARY KEY (`id_kendaraan`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `tb_tarif`
--
ALTER TABLE `tb_tarif`
  ADD PRIMARY KEY (`id_tarif`);

--
-- Indexes for table `tb_transaksi`
--
ALTER TABLE `tb_transaksi`
  ADD PRIMARY KEY (`id_parkir`),
  ADD KEY `id_kendaraan` (`id_kendaraan`),
  ADD KEY `id_tarif` (`id_tarif`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_area` (`id_area`);

--
-- Indexes for table `tb_user`
--
ALTER TABLE `tb_user`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_area_parkir`
--
ALTER TABLE `tb_area_parkir`
  MODIFY `id_area` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tb_kendaraan`
--
ALTER TABLE `tb_kendaraan`
  MODIFY `id_kendaraan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `tb_tarif`
--
ALTER TABLE `tb_tarif`
  MODIFY `id_tarif` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tb_transaksi`
--
ALTER TABLE `tb_transaksi`
  MODIFY `id_parkir` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `tb_user`
--
ALTER TABLE `tb_user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tb_kendaraan`
--
ALTER TABLE `tb_kendaraan`
  ADD CONSTRAINT `tb_kendaraan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`);

--
-- Constraints for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  ADD CONSTRAINT `tb_log_aktivitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`);

--
-- Constraints for table `tb_transaksi`
--
ALTER TABLE `tb_transaksi`
  ADD CONSTRAINT `tb_transaksi_ibfk_1` FOREIGN KEY (`id_kendaraan`) REFERENCES `tb_kendaraan` (`id_kendaraan`),
  ADD CONSTRAINT `tb_transaksi_ibfk_2` FOREIGN KEY (`id_tarif`) REFERENCES `tb_tarif` (`id_tarif`),
  ADD CONSTRAINT `tb_transaksi_ibfk_3` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`),
  ADD CONSTRAINT `tb_transaksi_ibfk_4` FOREIGN KEY (`id_area`) REFERENCES `tb_area_parkir` (`id_area`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
