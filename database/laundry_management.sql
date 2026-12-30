-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2026 at 11:28 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `laundry_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_pelanggan` varchar(30) NOT NULL,
  `outlet_id` int(11) DEFAULT NULL,
  `nama` varchar(120) NOT NULL,
  `telepon` varchar(25) NOT NULL,
  `alamat` text NOT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `loyalty_claimed_cycles` int(11) NOT NULL DEFAULT 0,
  `loyalty_bonus_available` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `kode_pelanggan`, `outlet_id`, `nama`, `telepon`, `alamat`, `jenis_kelamin`, `catatan`, `loyalty_claimed_cycles`, `loyalty_bonus_available`, `created_at`, `updated_at`) VALUES
(1, 'PLG-0001', 2, 'Ni Komang Ayu', '085237001101', 'Jl. Tukad Badung No. 12, Denpasar', 'Perempuan', 'Prefer pewangi lavender', 0, 0, '2026-12-19 13:15:39', '2026-12-24 06:39:36'),
(2, 'PLG-0002', 2, 'I Made Dharma', '081999001102', 'Jl. Raya Kerobokan No. 45, Kuta Utara', 'Laki-laki', 'Pisahkan baju putih', 0, 0, '2026-12-19 13:15:39', '2026-12-24 06:39:30'),
(3, 'PLG-0003', 2, 'Putu Wira', '087861001103', 'Jl. Gatsu Barat No. 19, Denpasar', 'Laki-laki', NULL, 0, 0, '2026-12-19 13:15:39', '2026-12-24 06:39:23'),
(4, 'PLG-0004', 2, 'Putu Mila Yuna', '0878610065165', 'jalan tukad unda', 'Perempuan', NULL, 0, 0, '2026-12-19 14:01:11', '2026-12-24 06:38:59'),
(5, 'PLG-0005', 1, 'sania', '082145225851', 'jalan tukad batanghari', 'Perempuan', 'test', 1, 0, '2026-12-23 08:48:46', '2026-12-24 08:01:34'),
(6, 'PLG-0006', 1, 'angel', '085157177155', 'jalan mana saya tau 9', 'Perempuan', NULL, 0, 0, '2026-12-24 06:19:15', '2026-12-24 06:38:32');

-- --------------------------------------------------------

--
-- Table structure for table `machines`
--

CREATE TABLE `machines` (
  `id` int(10) UNSIGNED NOT NULL,
  `outlet_id` int(10) UNSIGNED NOT NULL,
  `kode_mesin` varchar(20) NOT NULL,
  `nama_mesin` varchar(80) NOT NULL,
  `tipe_mesin` enum('washer','dryer') NOT NULL,
  `kapasitas_kg` decimal(5,2) NOT NULL DEFAULT 8.00,
  `tarif_siklus` int(10) UNSIGNED NOT NULL DEFAULT 10000,
  `durasi_menit` int(10) UNSIGNED NOT NULL DEFAULT 45,
  `status_mesin` enum('tersedia','dipakai','maintenance') NOT NULL DEFAULT 'tersedia',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `machines`
--

INSERT INTO `machines` (`id`, `outlet_id`, `kode_mesin`, `nama_mesin`, `tipe_mesin`, `kapasitas_kg`, `tarif_siklus`, `durasi_menit`, `status_mesin`, `created_at`) VALUES
(1, 1, 'WM-01', 'Washer Koin 01', 'washer', 8.00, 10000, 45, 'tersedia', '2026-12-23 02:20:23'),
(2, 1, 'DR-01', 'Dryer Koin 01', 'dryer', 8.00, 10000, 40, 'dipakai', '2026-12-23 02:20:23');

-- --------------------------------------------------------

--
-- Table structure for table `outlets`
--

CREATE TABLE `outlets` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_outlet` varchar(20) NOT NULL,
  `nama_outlet` varchar(120) NOT NULL,
  `alamat` text NOT NULL,
  `telepon` varchar(25) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `outlets`
--

INSERT INTO `outlets` (`id`, `kode_outlet`, `nama_outlet`, `alamat`, `telepon`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'OUT-DPS', 'Cabang Denpasar', 'Jl. Raya Puputan No. 88, Denpasar Selatan', '081234560001', 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(2, 'OUT-KUT', 'Cabang Kuta Utara', 'Jl. Raya Dalung No. 24, Kuta Utara, Badung', '081234560002', 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39');

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` int(10) UNSIGNED NOT NULL,
  `outlet_id` int(10) UNSIGNED NOT NULL,
  `jenis` enum('kiloan','satuan','selimut','bed_cover','express','lain') NOT NULL DEFAULT 'kiloan',
  `kategori_item` enum('siklus','additional') NOT NULL DEFAULT 'siklus',
  `tipe_siklus` enum('cuci','kering','kombo','lainnya') NOT NULL DEFAULT 'lainnya',
  `nama_paket` varchar(120) NOT NULL,
  `satuan` enum('kg','pcs') NOT NULL DEFAULT 'kg',
  `max_kg` decimal(5,2) DEFAULT NULL,
  `durasi_menit` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `harga` int(10) UNSIGNED NOT NULL,
  `estimasi_hari` tinyint(3) UNSIGNED NOT NULL DEFAULT 2,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `outlet_id`, `jenis`, `kategori_item`, `tipe_siklus`, `nama_paket`, `satuan`, `max_kg`, `durasi_menit`, `harga`, `estimasi_hari`, `is_active`, `created_at`, `updated_at`) VALUES
(11, 1, 'kiloan', 'siklus', 'cuci', 'Cuci Koin (Maks 8 Kg)', '', 8.00, 45, 10000, 1, 1, '2026-12-23 03:12:54', '2026-12-23 03:12:54'),
(12, 1, 'kiloan', 'siklus', 'kering', 'Kering Koin (Maks 8 Kg)', '', 8.00, 40, 10000, 1, 1, '2026-12-23 03:12:54', '2026-12-23 03:12:54'),
(13, 1, 'satuan', 'additional', 'lainnya', 'Sabun Cair', 'pcs', NULL, 0, 1000, 1, 1, '2026-12-23 03:12:54', '2026-12-23 03:12:54'),
(14, 1, 'satuan', 'additional', 'lainnya', 'Pelembut', 'pcs', NULL, 0, 1000, 1, 1, '2026-12-23 03:12:54', '2026-12-23 03:12:54'),
(15, 1, 'satuan', 'additional', 'lainnya', 'Setrika', 'kg', NULL, 0, 5000, 1, 1, '2026-12-23 03:12:54', '2026-12-24 06:33:06');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_invoice` varchar(60) NOT NULL,
  `outlet_id` int(10) UNSIGNED NOT NULL,
  `machine_id` int(10) UNSIGNED DEFAULT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `tgl_masuk` datetime NOT NULL DEFAULT current_timestamp(),
  `started_at` datetime DEFAULT NULL,
  `estimated_done_at` datetime DEFAULT NULL,
  `batas_waktu` datetime NOT NULL,
  `tgl_diambil` datetime DEFAULT NULL,
  `tgl_bayar` datetime DEFAULT NULL,
  `subtotal` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `tipe_diskon` enum('nominal','persen') NOT NULL DEFAULT 'nominal',
  `nilai_diskon` decimal(10,2) NOT NULL DEFAULT 0.00,
  `diskon_rupiah` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `biaya_tambahan` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_bayar` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_dibayar` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `kembalian` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status_cucian` enum('baru','proses','selesai','diambil') NOT NULL DEFAULT 'baru',
  `status_bayar` enum('belum_dibayar','sebagian','dibayar') NOT NULL DEFAULT 'belum_dibayar',
  `wa_status` enum('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `wa_sent_at` datetime DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `kode_invoice`, `outlet_id`, `machine_id`, `customer_id`, `user_id`, `tgl_masuk`, `started_at`, `estimated_done_at`, `batas_waktu`, `tgl_diambil`, `tgl_bayar`, `subtotal`, `tipe_diskon`, `nilai_diskon`, `diskon_rupiah`, `biaya_tambahan`, `total_bayar`, `jumlah_dibayar`, `kembalian`, `status_cucian`, `status_bayar`, `wa_status`, `wa_sent_at`, `catatan`, `created_at`, `updated_at`) VALUES
(7, 'INV/OUT-DPS/20261224/9031', 1, NULL, 5, 6, '2026-12-24 14:40:45', '2026-12-24 14:40:45', '2026-12-24 09:40:45', '2026-12-26 07:39:00', '2026-12-24 14:42:13', '2026-12-24 07:40:45', 22000, 'nominal', 0.00, 0, 0, 22000, 22000, 0, 'diambil', 'dibayar', 'sent', '2026-12-24 14:41:20', NULL, '2026-12-24 06:40:45', '2026-12-24 06:42:13'),
(8, 'INV/OUT-DPS/20261224/4640', 1, NULL, 5, 6, '2026-12-24 14:55:42', '2026-12-24 14:55:42', '2026-12-24 09:55:42', '2026-12-26 07:54:00', '2026-12-24 14:56:00', '2026-12-24 07:55:42', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 10000, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 06:55:42', '2026-12-24 06:56:00'),
(9, 'INV/OUT-DPS/20261224/3567', 1, NULL, 5, 6, '2026-12-24 14:57:51', '2026-12-24 14:57:51', '2026-12-24 09:57:51', '2026-12-26 07:56:00', '2026-12-24 14:57:56', '2026-12-24 14:58:10', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 06:57:51', '2026-12-24 06:58:10'),
(10, 'INV/OUT-DPS/20261224/2772', 1, NULL, 5, 6, '2026-12-24 14:58:23', '2026-12-24 14:58:23', '2026-12-24 09:58:23', '2026-12-26 07:58:00', '2026-12-24 14:58:38', '2026-12-24 14:58:31', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 06:58:23', '2026-12-24 06:58:38'),
(11, 'INV/OUT-DPS/20261224/7384', 1, NULL, 5, 6, '2026-12-24 14:59:21', '2026-12-24 14:59:21', '2026-12-24 09:59:21', '2026-12-26 07:58:00', '2026-12-24 14:59:27', '2026-12-24 14:59:34', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 06:59:21', '2026-12-24 06:59:34'),
(12, 'INV/OUT-DPS/20261224/9923', 1, NULL, 5, 6, '2026-12-24 15:00:30', '2026-12-24 15:00:30', '2026-12-24 10:00:30', '2026-12-26 08:00:00', '2026-12-24 15:00:43', '2026-12-24 15:00:34', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 07:00:30', '2026-12-24 07:00:43'),
(13, 'INV/OUT-DPS/20261224/3193', 1, NULL, 5, 6, '2026-12-24 15:01:07', '2026-12-24 15:01:07', '2026-12-24 10:01:07', '2026-12-26 08:00:00', '2026-12-24 15:07:33', '2026-12-24 08:01:07', 10000, 'nominal', 0.00, 0, 0, 10000, 10000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 07:01:07', '2026-12-24 07:07:33'),
(14, 'INV/OUT-DPS/20261224/1708', 1, NULL, 5, 6, '2026-12-24 15:01:45', '2026-12-24 15:01:45', '2026-12-24 10:01:45', '2026-12-26 08:01:00', '2026-12-24 15:01:52', '2026-12-24 08:01:45', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 07:01:45', '2026-12-24 07:01:52'),
(15, 'INV/OUT-DPS/20261224/6708', 1, NULL, 5, 6, '2026-12-24 15:08:07', '2026-12-24 15:08:07', '2026-12-24 10:08:07', '2026-12-26 08:07:00', '2026-12-24 15:58:55', '2026-12-24 08:08:07', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 07:08:07', '2026-12-24 07:58:55'),
(16, 'INV/OUT-DPS/20261224/4844', 1, NULL, 5, 6, '2026-12-24 15:08:25', '2026-12-24 15:08:25', '2026-12-24 10:08:25', '2026-12-26 08:08:00', '2026-12-24 15:08:29', '2026-12-24 08:08:25', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 07:08:25', '2026-12-24 07:08:29'),
(17, 'INV/OUT-DPS/20261224/5722', 1, NULL, 5, 6, '2026-12-24 15:58:22', '2026-12-24 15:58:22', '2026-12-24 10:58:22', '2026-12-26 08:57:00', '2026-12-24 15:58:30', '2026-12-24 15:58:26', 20000, 'nominal', 0.00, 0, 0, 20000, 20000, 0, 'diambil', 'dibayar', 'pending', NULL, NULL, '2026-12-24 07:58:22', '2026-12-24 07:58:30'),
(18, 'INV/OUT-DPS/20261224/4603', 1, NULL, 5, 6, '2026-12-24 16:01:34', '2026-12-24 16:01:34', '2026-12-24 11:01:34', '2026-12-26 08:58:00', '2026-12-24 16:02:22', '2026-12-24 16:02:15', 55000, 'nominal', 0.00, 20000, 0, 35000, 35000, 0, 'diambil', 'dibayar', 'pending', NULL, '[Gift Loyalitas 10x: Gratis 1 Cuci 8kg + 1 Kering 8kg]', '2026-12-24 08:01:34', '2026-12-24 08:02:22'),
(19, 'INV/OUT-DPS/20261226/3735', 1, NULL, 6, 6, '2026-12-26 14:46:45', '2026-12-26 14:46:45', '2026-12-26 09:46:45', '2026-12-28 07:46:00', NULL, '2026-12-26 14:46:56', 34000, 'nominal', 0.00, 0, 0, 34000, 34000, 0, 'baru', 'dibayar', 'pending', NULL, NULL, '2026-12-26 06:46:45', '2026-12-26 06:46:56');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_items`
--

CREATE TABLE `transaction_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `package_id` int(10) UNSIGNED NOT NULL,
  `qty` decimal(8,2) NOT NULL,
  `harga_satuan` int(10) UNSIGNED NOT NULL,
  `subtotal_item` int(10) UNSIGNED NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaction_items`
--

INSERT INTO `transaction_items` (`id`, `transaction_id`, `package_id`, `qty`, `harga_satuan`, `subtotal_item`, `keterangan`, `created_at`) VALUES
(13, 7, 11, 1.00, 10000, 10000, NULL, '2026-12-24 06:40:45'),
(14, 7, 12, 1.00, 10000, 10000, NULL, '2026-12-24 06:40:45'),
(15, 7, 14, 2.00, 1000, 2000, NULL, '2026-12-24 06:40:45'),
(16, 8, 11, 1.00, 10000, 10000, NULL, '2026-12-24 06:55:42'),
(17, 8, 12, 1.00, 10000, 10000, NULL, '2026-12-24 06:55:42'),
(18, 9, 11, 1.00, 10000, 10000, NULL, '2026-12-24 06:57:51'),
(19, 9, 12, 1.00, 10000, 10000, NULL, '2026-12-24 06:57:51'),
(20, 10, 11, 1.00, 10000, 10000, NULL, '2026-12-24 06:58:23'),
(21, 10, 12, 1.00, 10000, 10000, NULL, '2026-12-24 06:58:23'),
(22, 11, 11, 1.00, 10000, 10000, NULL, '2026-12-24 06:59:21'),
(23, 11, 12, 1.00, 10000, 10000, NULL, '2026-12-24 06:59:21'),
(24, 12, 11, 1.00, 10000, 10000, NULL, '2026-12-24 07:00:30'),
(25, 12, 12, 1.00, 10000, 10000, NULL, '2026-12-24 07:00:30'),
(26, 13, 11, 1.00, 10000, 10000, NULL, '2026-12-24 07:01:07'),
(27, 14, 11, 1.00, 10000, 10000, NULL, '2026-12-24 07:01:45'),
(28, 14, 12, 1.00, 10000, 10000, NULL, '2026-12-24 07:01:45'),
(29, 15, 11, 1.00, 10000, 10000, NULL, '2026-12-24 07:08:08'),
(30, 15, 12, 1.00, 10000, 10000, NULL, '2026-12-24 07:08:08'),
(31, 16, 11, 1.00, 10000, 10000, NULL, '2026-12-24 07:08:25'),
(32, 16, 12, 1.00, 10000, 10000, NULL, '2026-12-24 07:08:25'),
(33, 17, 11, 1.00, 10000, 10000, NULL, '2026-12-24 07:58:22'),
(34, 17, 12, 1.00, 10000, 10000, NULL, '2026-12-24 07:58:22'),
(35, 18, 12, 1.00, 10000, 10000, NULL, '2026-12-24 08:01:34'),
(36, 18, 11, 1.00, 10000, 10000, NULL, '2026-12-24 08:01:34'),
(37, 18, 15, 7.00, 5000, 35000, NULL, '2026-12-24 08:01:34'),
(38, 19, 11, 2.00, 10000, 20000, NULL, '2026-12-26 06:46:45'),
(39, 19, 12, 1.00, 10000, 10000, NULL, '2026-12-26 06:46:45'),
(40, 19, 13, 4.00, 1000, 4000, NULL, '2026-12-26 06:46:45');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_payments`
--

CREATE TABLE `transaction_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `metode_bayar` enum('tunai','qris','transfer') NOT NULL DEFAULT 'tunai',
  `nominal_bayar` int(10) UNSIGNED NOT NULL,
  `uang_diterima` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `kembalian` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `keterangan` varchar(255) DEFAULT NULL,
  `paid_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaction_payments`
--

INSERT INTO `transaction_payments` (`id`, `transaction_id`, `user_id`, `metode_bayar`, `nominal_bayar`, `uang_diterima`, `kembalian`, `keterangan`, `paid_at`) VALUES
(4, 7, 6, 'transfer', 22000, 22000, 0, 'Pembayaran awal transaksi', '2026-12-24 14:40:45'),
(5, 8, 6, 'tunai', 20000, 30000, 10000, 'Pembayaran awal transaksi', '2026-12-24 14:55:42'),
(6, 9, 6, 'transfer', 20000, 20000, 0, 'Pelunasan tagihan', '2026-12-24 14:58:10'),
(7, 10, 6, 'tunai', 20000, 20000, 0, 'Pelunasan tagihan', '2026-12-24 14:58:31'),
(8, 11, 6, 'tunai', 20000, 20000, 0, 'Pelunasan tagihan', '2026-12-24 14:59:34'),
(9, 12, 6, 'tunai', 20000, 20000, 0, 'Pelunasan tagihan', '2026-12-24 15:00:34'),
(10, 13, 6, 'qris', 10000, 10000, 0, 'Pembayaran awal transaksi', '2026-12-24 15:01:07'),
(11, 14, 6, 'tunai', 20000, 20000, 0, 'Pembayaran awal transaksi', '2026-12-24 15:01:45'),
(12, 15, 6, 'tunai', 20000, 20000, 0, 'Pembayaran awal transaksi', '2026-12-24 15:08:08'),
(13, 16, 6, 'tunai', 20000, 20000, 0, 'Pembayaran awal transaksi', '2026-12-24 15:08:25'),
(14, 17, 6, 'tunai', 20000, 20000, 0, 'Pelunasan tagihan', '2026-12-24 15:58:26'),
(15, 18, 6, 'tunai', 35000, 35000, 0, 'Pelunasan tagihan', '2026-12-24 16:02:15'),
(16, 19, 6, 'tunai', 34000, 34000, 0, 'Pelunasan tagihan', '2026-12-26 14:46:56');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_status_logs`
--

CREATE TABLE `transaction_status_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `status_lama` enum('baru','proses','selesai','diambil') DEFAULT NULL,
  `status_baru` enum('baru','proses','selesai','diambil') NOT NULL,
  `catatan_log` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaction_status_logs`
--

INSERT INTO `transaction_status_logs` (`id`, `transaction_id`, `user_id`, `status_lama`, `status_baru`, `catatan_log`, `created_at`) VALUES
(5, 7, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 06:40:45'),
(6, 7, 6, 'baru', 'selesai', 'sudah seelsai', '2026-12-24 06:41:05'),
(7, 7, 6, 'selesai', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 06:42:13'),
(8, 8, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 06:55:42'),
(9, 8, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 06:56:00'),
(10, 9, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 06:57:51'),
(11, 9, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 06:57:56'),
(12, 10, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 06:58:23'),
(13, 10, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 06:58:38'),
(14, 11, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 06:59:21'),
(15, 11, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 06:59:27'),
(16, 12, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 07:00:30'),
(17, 12, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 07:00:43'),
(18, 13, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 07:01:07'),
(19, 14, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 07:01:45'),
(20, 14, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 07:01:52'),
(21, 13, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 07:07:33'),
(22, 15, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 07:08:08'),
(23, 16, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 07:08:25'),
(24, 16, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 07:08:29'),
(25, 17, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-24 07:58:22'),
(26, 17, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 07:58:30'),
(27, 15, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 07:58:55'),
(28, 18, 6, NULL, 'baru', 'Transaksi dibuat dengan klaim Gift Loyalitas 10x (1 Cuci 8kg + 1 Kering 8kg)', '2026-12-24 08:01:34'),
(29, 18, 6, 'baru', 'baru', 'Status diubah menjadi baru', '2026-12-24 08:02:18'),
(30, 18, 6, 'baru', 'diambil', 'Status diubah menjadi diambil', '2026-12-24 08:02:22'),
(31, 19, 6, NULL, 'baru', 'Transaksi dibuat tanpa pemilihan mesin', '2026-12-26 06:46:45');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `outlet_id` int(10) UNSIGNED NOT NULL,
  `nama_lengkap` varchar(120) NOT NULL,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','kasir','owner') NOT NULL DEFAULT 'kasir',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `outlet_id`, `nama_lengkap`, `username`, `password_hash`, `role`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES
(6, 1, 'saachan', 'saachan', '$2y$10$HBQFCVIFn05TZlur71BwTOA3srok066GeEaHsGOriwUsrlECdAqWe', 'admin', 1, '2026-12-30 17:54:53', '2026-12-19 13:25:55', '2026-12-30 09:54:53'),
(9, 1, 'kirana', 'kirana', '$2y$10$v8FRQ975zw7oUvODiPi3Vu.7iSSp.o032m3g/349KOLsKAOm2VWIG', 'kasir', 1, '2026-12-23 16:58:36', '2026-12-23 08:58:24', '2026-12-23 08:58:36');

-- --------------------------------------------------------

--
-- Table structure for table `wa_notifications`
--

CREATE TABLE `wa_notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `no_wa` varchar(25) NOT NULL,
  `pesan` text NOT NULL,
  `status` enum('sent','failed') NOT NULL,
  `response_raw` text DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wa_notifications`
--

INSERT INTO `wa_notifications` (`id`, `transaction_id`, `no_wa`, `pesan`, `status`, `response_raw`, `sent_at`) VALUES
(45, 7, '6282145225851', 'Halo Kak sania, titipan cuciannya sudah selesai nih.\nSilakan diambil ya — Kode Invoice: INV/OUT-DPS/20261224/9031 (Cabang Denpasar).\nCek status: http://localhost/laundry_management/cek_status.php?invoice=INV%2FOUT-DPS%2F20261224%2F9031\nTerima kasih!', 'failed', 'READY_WA_ME_NO_API', '2026-12-24 06:41:05'),
(46, 7, '6282145225851', 'Halo Kak sania, titipan cuciannya sudah selesai nih.\nSilakan diambil ya — Kode Invoice: INV/OUT-DPS/20261224/9031 (Cabang Denpasar).\nCek status: http://localhost/laundry_management/cek_status.php?invoice=INV%2FOUT-DPS%2F20261224%2F9031\nTerima kasih!', 'sent', 'SENT_MANUAL_WA_ME', '2026-12-24 06:41:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_customers_kode` (`kode_pelanggan`),
  ADD KEY `idx_customers_nama` (`nama`),
  ADD KEY `idx_customers_telepon` (`telepon`);

--
-- Indexes for table `machines`
--
ALTER TABLE `machines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_outlet_kode_mesin` (`outlet_id`,`kode_mesin`);

--
-- Indexes for table `outlets`
--
ALTER TABLE `outlets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_outlets_kode` (`kode_outlet`),
  ADD KEY `idx_outlets_active` (`is_active`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_packages_outlet_active` (`outlet_id`,`is_active`),
  ADD KEY `idx_packages_jenis` (`jenis`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_transactions_invoice` (`kode_invoice`),
  ADD KEY `idx_transactions_outlet_tgl` (`outlet_id`,`tgl_masuk`),
  ADD KEY `idx_transactions_customer` (`customer_id`),
  ADD KEY `idx_transactions_user` (`user_id`),
  ADD KEY `idx_transactions_status_cucian` (`status_cucian`),
  ADD KEY `idx_transactions_status_bayar` (`status_bayar`),
  ADD KEY `fk_transactions_machine` (`machine_id`);

--
-- Indexes for table `transaction_items`
--
ALTER TABLE `transaction_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_items_transaction` (`transaction_id`),
  ADD KEY `idx_items_package` (`package_id`);

--
-- Indexes for table `transaction_payments`
--
ALTER TABLE `transaction_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payments_trx` (`transaction_id`,`paid_at`),
  ADD KEY `idx_payments_user` (`user_id`);

--
-- Indexes for table `transaction_status_logs`
--
ALTER TABLE `transaction_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status_logs_trx` (`transaction_id`,`created_at`),
  ADD KEY `idx_status_logs_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_users_username` (`username`),
  ADD KEY `idx_users_outlet` (`outlet_id`),
  ADD KEY `idx_users_role_active` (`role`,`is_active`);

--
-- Indexes for table `wa_notifications`
--
ALTER TABLE `wa_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_wa_trx` (`transaction_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `machines`
--
ALTER TABLE `machines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `outlets`
--
ALTER TABLE `outlets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `transaction_items`
--
ALTER TABLE `transaction_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `transaction_payments`
--
ALTER TABLE `transaction_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `transaction_status_logs`
--
ALTER TABLE `transaction_status_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `wa_notifications`
--
ALTER TABLE `wa_notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `machines`
--
ALTER TABLE `machines`
  ADD CONSTRAINT `fk_machines_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`);

--
-- Constraints for table `packages`
--
ALTER TABLE `packages`
  ADD CONSTRAINT `fk_packages_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transactions_machine` FOREIGN KEY (`machine_id`) REFERENCES `machines` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_trx_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_trx_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_trx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `transaction_items`
--
ALTER TABLE `transaction_items`
  ADD CONSTRAINT `fk_items_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_items_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transaction_payments`
--
ALTER TABLE `transaction_payments`
  ADD CONSTRAINT `fk_payments_trx` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `transaction_status_logs`
--
ALTER TABLE `transaction_status_logs`
  ADD CONSTRAINT `fk_status_logs_trx` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_status_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `wa_notifications`
--
ALTER TABLE `wa_notifications`
  ADD CONSTRAINT `fk_wa_trx` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
