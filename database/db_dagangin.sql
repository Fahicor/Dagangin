-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 06, 2026 at 06:17 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_dagangin`
--

-- --------------------------------------------------------

--
-- Table structure for table `pembelian`
--

CREATE TABLE `pembelian` (
  `id_pembelian` int UNSIGNED NOT NULL,
  `id_user` int UNSIGNED NOT NULL,
  `id_produk` int UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `nama_barang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('bahan','perlengkapan') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bahan',
  `jumlah` decimal(12,2) NOT NULL DEFAULT '0.00',
  `satuan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pcs',
  `harga_satuan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `harga_total` decimal(15,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembelian`
--

INSERT INTO `pembelian` (`id_pembelian`, `id_user`, `id_produk`, `tanggal`, `nama_barang`, `jenis`, `jumlah`, `satuan`, `harga_satuan`, `harga_total`) VALUES
(20, 11, 9, '2026-12-06', 'Pisang Kepok', 'bahan', 3.00, 'Sisir', 12000.00, 36000.00),
(21, 11, 9, '2026-12-06', 'Cokelat Batang', 'bahan', 1.00, 'kg', 45000.00, 45000.00),
(22, 11, 9, '2026-12-06', 'Standing Pouch', 'perlengkapan', 50.00, 'pcs', 600.00, 30000.00),
(23, 11, 9, '2026-12-06', 'Stiker Label Logo', 'perlengkapan', 50.00, 'lembar', 300.00, 15000.00),
(25, 11, 10, '2026-12-01', 'Bakso Ikan Mentah', 'bahan', 3.00, 'bungkus', 18000.00, 54000.00),
(26, 11, 10, '2026-12-01', 'Cabai Bubuk', 'bahan', 500.00, 'gram', 70.00, 35000.00),
(27, 11, 10, '2026-12-03', 'Standing Pouch', 'perlengkapan', 50.00, 'pcs', 500.00, 25000.00),
(28, 11, 10, '2026-12-04', 'Stiker Label Logo', 'perlengkapan', 50.00, 'lembar', 300.00, 15000.00);

-- --------------------------------------------------------

--
-- Table structure for table `penitipan`
--

CREATE TABLE `penitipan` (
  `id_penitipan` int UNSIGNED NOT NULL,
  `id_user` int UNSIGNED NOT NULL,
  `id_produk` int UNSIGNED NOT NULL,
  `nama_produk` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lokasi` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tautan_maps` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal` date NOT NULL,
  `jumlah` decimal(12,2) NOT NULL DEFAULT '0.00',
  `satuan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pcs',
  `status` enum('dititip','diambil') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dititip',
  `harga_satuan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `harga_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tanggal_diambil` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penitipan`
--

INSERT INTO `penitipan` (`id_penitipan`, `id_user`, `id_produk`, `nama_produk`, `nama_lokasi`, `tautan_maps`, `tanggal`, `jumlah`, `satuan`, `status`, `harga_satuan`, `harga_total`, `tanggal_diambil`) VALUES
(6, 11, 10, 'Basreng Daun Jeruk Pedas', 'warung intan (SDN 1 Depok)', NULL, '2026-12-06', 15.00, 'pcs', 'dititip', 8000.00, 120000.00, NULL),
(7, 11, 9, 'Keripik Pisang Cokelat Lumer', 'Kantin Pabrik A', NULL, '2026-12-06', 10.00, 'pcs', 'diambil', 10000.00, 100000.00, '2026-12-06'),
(8, 11, 10, 'Basreng Daun Jeruk Pedas', 'Kantin Univ. UPH', 'https://maps.app.goo.gl/zKzbhapJZCAPYXBR9', '2026-12-06', 20.00, 'pcs', 'dititip', 10000.00, 200000.00, NULL),
(9, 11, 9, 'Keripik Pisang Cokelat Lumer', 'mama yuli (SMPN 3 Karawaci)', NULL, '2026-12-06', 10.00, 'pcs', 'dititip', 8000.00, 80000.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id_produk` int UNSIGNED NOT NULL,
  `id_user` int UNSIGNED NOT NULL,
  `nama_produk` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id_produk`, `id_user`, `nama_produk`) VALUES
(10, 11, 'Basreng Daun Jeruk Pedas'),
(9, 11, 'Keripik Pisang Cokelat Lumer');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int UNSIGNED NOT NULL,
  `id_user` int UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('masuk','keluar') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lainnya',
  `keterangan` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `sumber` enum('otomatis','manual') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `id_pembelian` int UNSIGNED DEFAULT NULL,
  `id_penitipan` int UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `id_user`, `tanggal`, `jenis`, `kategori`, `keterangan`, `nominal`, `sumber`, `id_pembelian`, `id_penitipan`) VALUES
(28, 11, '2026-12-06', 'keluar', 'pembelian', 'Pembelian bahan: Pisang Kepok', 36000.00, 'otomatis', 20, NULL),
(29, 11, '2026-12-06', 'keluar', 'pembelian', 'Pembelian bahan: Cokelat Batang', 45000.00, 'otomatis', 21, NULL),
(30, 11, '2026-12-06', 'keluar', 'pembelian', 'Pembelian perlengkapan: Standing Pouch', 30000.00, 'otomatis', 22, NULL),
(31, 11, '2026-12-06', 'keluar', 'pembelian', 'Pembelian perlengkapan: Stiker Label Logo', 15000.00, 'otomatis', 23, NULL),
(33, 11, '2026-12-01', 'keluar', 'pembelian', 'Pembelian bahan: Bakso Ikan Mentah', 54000.00, 'otomatis', 25, NULL),
(34, 11, '2026-12-01', 'keluar', 'pembelian', 'Pembelian bahan: Cabai Bubuk', 35000.00, 'otomatis', 26, NULL),
(35, 11, '2026-12-03', 'keluar', 'pembelian', 'Pembelian perlengkapan: Standing Pouch', 25000.00, 'otomatis', 27, NULL),
(36, 11, '2026-12-04', 'keluar', 'pembelian', 'Pembelian perlengkapan: Stiker Label Logo', 15000.00, 'otomatis', 28, NULL),
(37, 11, '2026-12-06', 'masuk', 'penitipan', 'Penitipan Keripik Pisang Cokelat Lumer - Kantin Pabrik A (10 pcs)', 100000.00, 'otomatis', NULL, 7),
(38, 11, '2026-12-05', 'masuk', 'modal', 'Donasi', 80000.00, 'manual', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id_user` int UNSIGNED NOT NULL,
  `nama` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_toko` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_toko` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lokasi_toko` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kata_sandi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id_user`, `nama`, `nama_toko`, `logo_toko`, `lokasi_toko`, `email`, `no_hp`, `kata_sandi`) VALUES
(11, 'Yanti Putri', 'Mama Yanti', 'uploads/logos/brand_11_85b9142975f5.jpg', 'Jl. Margonda Raya, Kota Depok, Jawa Barat 16424', 'yanti@gmail.com', '08123459876', '$2y$10$dL3.VThVnYlBT3SXTbBhkOwjdNYQ1PitCP4n4/6Zrdm401PmzL4iy');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD PRIMARY KEY (`id_pembelian`),
  ADD KEY `idx_pembelian_user` (`id_user`),
  ADD KEY `idx_pembelian_produk` (`id_produk`),
  ADD KEY `idx_pembelian_tanggal` (`tanggal`),
  ADD KEY `idx_pembelian_barang` (`nama_barang`);

--
-- Indexes for table `penitipan`
--
ALTER TABLE `penitipan`
  ADD PRIMARY KEY (`id_penitipan`),
  ADD KEY `idx_penitipan_user` (`id_user`),
  ADD KEY `idx_penitipan_produk` (`id_produk`),
  ADD KEY `idx_penitipan_nama_produk` (`nama_produk`),
  ADD KEY `idx_penitipan_tanggal` (`tanggal`),
  ADD KEY `idx_penitipan_status` (`status`),
  ADD KEY `idx_penitipan_lokasi` (`nama_lokasi`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD UNIQUE KEY `uq_produk_user_nama` (`id_user`,`nama_produk`),
  ADD KEY `idx_produk_user` (`id_user`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `uq_transaksi_pembelian` (`id_pembelian`),
  ADD UNIQUE KEY `uq_transaksi_penitipan` (`id_penitipan`),
  ADD KEY `idx_transaksi_user` (`id_user`),
  ADD KEY `idx_transaksi_tanggal` (`tanggal`),
  ADD KEY `idx_transaksi_jenis` (`jenis`),
  ADD KEY `idx_transaksi_sumber` (`sumber`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_user_nama` (`nama`),
  ADD UNIQUE KEY `uq_user_email` (`email`),
  ADD UNIQUE KEY `uq_user_no_hp` (`no_hp`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pembelian`
--
ALTER TABLE `pembelian`
  MODIFY `id_pembelian` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `penitipan`
--
ALTER TABLE `penitipan`
  MODIFY `id_penitipan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD CONSTRAINT `fk_pembelian_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembelian_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `penitipan`
--
ALTER TABLE `penitipan`
  ADD CONSTRAINT `fk_penitipan_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_penitipan_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `fk_produk_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_pembelian` FOREIGN KEY (`id_pembelian`) REFERENCES `pembelian` (`id_pembelian`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_penitipan` FOREIGN KEY (`id_penitipan`) REFERENCES `penitipan` (`id_penitipan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
