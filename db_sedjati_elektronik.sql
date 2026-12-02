-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 13, 2026 at 08:17 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_sedjati_elektronik`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT NULL,
  `min_stok` int(11) DEFAULT NULL,
  `aktif` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`kode`, `nama`, `kategori`, `harga`, `stok`, `min_stok`, `aktif`) VALUES
('LMP-001', 'Lampu LED Phillip 3 Watt', 'Lampu & Penerangan', 23500, 1, 6, 1);

-- --------------------------------------------------------

--
-- Table structure for table `penjualan`
--

CREATE TABLE `penjualan` (
  `id` int(11) NOT NULL,
  `kode_barang` varchar(20) DEFAULT NULL,
  `nama_barang` varchar(100) DEFAULT '',
  `qty` int(11) DEFAULT NULL,
  `total` int(11) DEFAULT NULL,
  `tipe_transaksi` varchar(20) DEFAULT 'keluar',
  `tanggal` datetime DEFAULT NULL,
  `vendor` varchar(100) DEFAULT '-',
  `harga_beli` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penjualan`
--

INSERT INTO `penjualan` (`id`, `kode_barang`, `nama_barang`, `qty`, `total`, `tipe_transaksi`, `tanggal`, `vendor`, `harga_beli`) VALUES
(1, 'BRG-001', '', 10, 2500000, 'masuk', '2026-10-17 20:15:15', 'PT. Eterna Kabel Indo', 250000),
(2, 'BRG-002', '', 30, 900000, 'masuk', '2026-10-18 20:15:15', 'PT. Philips Jaya Abadi', 30000),
(3, 'BRG-003', '', 20, 360000, 'masuk', '2026-10-19 20:15:15', 'PT. Panasonic Gobel Indonesia', 18000),
(4, 'BRG-004', '', 15, 780000, 'masuk', '2026-10-20 20:15:15', 'PT. Broco Components Indonesia', 52000),
(5, 'BRG-005', '', 25, 1575000, 'masuk', '2026-10-21 20:15:15', 'PT. Uticon Utama', 63000),
(6, 'BRG-001', '', 2, 590000, 'keluar', '2026-10-17 10:00:00', '-', 0),
(7, 'BRG-002', '', 5, 190000, 'keluar', '2026-10-18 11:30:00', '-', 0),
(8, 'BRG-003', '', 4, 90000, 'keluar', '2026-10-19 14:15:00', '-', 0),
(9, 'BRG-001', '', 1, 295000, 'keluar', '2026-10-20 09:45:00', '-', 0),
(10, 'BRG-004', '', 3, 195000, 'keluar', '2026-10-21 13:20:00', '-', 0),
(11, 'BRG-002', '', 8, 304000, 'keluar', '2026-10-22 16:10:00', '-', 0),
(12, 'BRG-005', '', 5, 390000, 'keluar', '2026-10-22 17:00:00', '-', 0),
(13, 'BRG-001', '', 3, 885000, 'keluar', '2026-10-23 10:30:00', '-', 0),
(14, 'BRG-002', '', 6, 228000, 'keluar', '2026-10-23 11:15:00', '-', 0),
(15, 'BRG-003', '', 5, 112500, 'keluar', '2026-10-23 14:00:00', '-', 0),
(16, 'BRG-001', '', 1, 295000, 'keluar', '2026-10-24 01:27:18', '-', 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(50) DEFAULT NULL,
  `role` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'karyawan', 'kasir123', 'admin'),
(2, 'bos', 'bos123', 'owner');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`kode`);

--
-- Indexes for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `penjualan`
--
ALTER TABLE `penjualan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
