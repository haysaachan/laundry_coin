-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 19, 2026 at 04:21 PM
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
  `nama` varchar(120) NOT NULL,
  `telepon` varchar(25) NOT NULL,
  `alamat` text NOT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `kode_pelanggan`, `nama`, `telepon`, `alamat`, `jenis_kelamin`, `catatan`, `created_at`, `updated_at`) VALUES
(1, 'PLG-0001', 'Ni Komang Ayu', '085237001101', 'Jl. Tukad Badung No. 12, Denpasar', 'Perempuan', 'Prefer pewangi lavender', '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(2, 'PLG-0002', 'I Made Dharma', '081999001102', 'Jl. Raya Kerobokan No. 45, Kuta Utara', 'Laki-laki', 'Pisahkan baju putih', '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(3, 'PLG-0003', 'Putu Wira', '087861001103', 'Jl. Gatsu Barat No. 19, Denpasar', 'Laki-laki', NULL, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(4, 'PLG-0004', 'Putu Mila Yuna', '0878610065165', 'jalan tukad unda', 'Perempuan', NULL, '2026-12-19 14:01:11', '2026-12-19 14:01:11');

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
  `nama_paket` varchar(120) NOT NULL,
  `satuan` enum('kg','pcs') NOT NULL DEFAULT 'kg',
  `harga` int(10) UNSIGNED NOT NULL,
  `estimasi_hari` tinyint(3) UNSIGNED NOT NULL DEFAULT 2,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `outlet_id`, `jenis`, `nama_paket`, `satuan`, `harga`, `estimasi_hari`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'kiloan', 'Cuci Komplit Kiloan (Cuci + Setrika)', 'kg', 7000, 2, 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(2, 1, 'kiloan', 'Setrika Saja Kiloan', 'kg', 5000, 1, 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(3, 1, 'express', 'Express 1 Hari Kiloan', 'kg', 12000, 1, 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(4, 1, 'selimut', 'Cuci Selimut Standar', 'pcs', 18000, 3, 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(5, 1, 'bed_cover', 'Cuci Bed Cover Queen/King', 'pcs', 25000, 3, 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(6, 1, 'satuan', 'Cuci Setrika Kemeja / Kaos', 'pcs', 8000, 2, 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(7, 2, 'kiloan', 'Cuci Komplit Kiloan', 'kg', 7500, 2, 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(8, 2, 'bed_cover', 'Cuci Bed Cover', 'pcs', 27000, 3, 1, '2026-12-19 13:15:39', '2026-12-19 13:15:39');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_invoice` varchar(60) NOT NULL,
  `outlet_id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `tgl_masuk` datetime NOT NULL DEFAULT current_timestamp(),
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
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `kode_invoice`, `outlet_id`, `customer_id`, `user_id`, `tgl_masuk`, `batas_waktu`, `tgl_diambil`, `tgl_bayar`, `subtotal`, `tipe_diskon`, `nilai_diskon`, `diskon_rupiah`, `biaya_tambahan`, `total_bayar`, `jumlah_dibayar`, `kembalian`, `status_cucian`, `status_bayar`, `catatan`, `created_at`, `updated_at`) VALUES
(1, 'INV/OUT-DPS/20261219/0001', 1, 1, 2, '2026-12-19 09:00:00', '2026-12-21 09:00:00', NULL, '2026-12-19 09:05:00', 21000, 'nominal', 0.00, 0, 0, 21000, 25000, 4000, 'proses', 'dibayar', '3 kg cuci komplit', '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(2, 'INV/OUT-DPS/20261219/0002', 1, 2, 2, '2026-12-19 11:30:00', '2026-12-22 11:30:00', NULL, NULL, 43000, 'nominal', 3000.00, 3000, 0, 40000, 15000, 0, 'baru', 'sebagian', 'DP Rp 15.000, sisa bayar saat ambil', '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(3, 'INV/OUT-DPS/20261219/0003', 1, 3, 6, '2026-12-19 22:01:48', '2026-12-21 15:01:00', NULL, '2026-12-19 22:02:13', 27000, 'nominal', 0.00, 0, 0, 27000, 27000, 0, 'baru', 'dibayar', NULL, '2026-12-19 14:01:48', '2026-12-19 14:02:13');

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
(1, 1, 1, 3.00, 7000, 21000, 'Dilipat rapi', '2026-12-19 13:15:39'),
(2, 2, 1, 2.00, 7000, 14000, 'Baju harian', '2026-12-19 13:15:39'),
(3, 2, 5, 1.00, 25000, 25000, 'Bed cover king', '2026-12-19 13:15:39'),
(4, 2, 6, 0.50, 8000, 4000, 'Cek item', '2026-12-19 13:15:39'),
(5, 3, 8, 1.00, 27000, 27000, NULL, '2026-12-19 14:01:48');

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
(1, 1, 2, 'tunai', 21000, 25000, 4000, 'Pembayaran lunas saat masuk', '2026-12-19 09:05:00'),
(2, 2, 2, 'tunai', 15000, 15000, 0, 'DP awal transaksi', '2026-12-19 11:30:00'),
(3, 3, 6, 'qris', 27000, 27000, 0, 'Pelunasan tagihan', '2026-12-19 22:02:13');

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
(1, 1, 2, NULL, 'baru', 'Transaksi dibuat oleh kasir', '2026-12-19 01:00:00'),
(2, 1, 2, 'baru', 'proses', 'Mulai proses cuci & setrika', '2026-12-19 02:15:00'),
(3, 2, 2, NULL, 'baru', 'Transaksi dibuat dengan pembayaran DP', '2026-12-19 03:30:00'),
(4, 3, 6, NULL, 'baru', 'Transaksi dibuat dengan kode invoice INV/OUT-DPS/20261219/0003', '2026-12-19 14:01:48'),
(5, 3, 6, 'baru', 'baru', 'Status diubah menjadi baru', '2026-12-19 14:02:16');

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
(1, 1, 'Ketut Sania (Admin)', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, NULL, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(2, 1, 'Kasir Denpasar', 'kasir_dps', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', 1, NULL, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(3, 2, 'Kasir Kuta Utara', 'kasir_kut', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', 1, NULL, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(4, 1, 'Pemilik Laundry', 'owner', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', 1, NULL, '2026-12-19 13:15:39', '2026-12-19 13:15:39'),
(6, 1, 'saachan', 'saachan', '$2y$10$HBQFCVIFn05TZlur71BwTOA3srok066GeEaHsGOriwUsrlECdAqWe', 'admin', 1, '2026-12-19 22:10:01', '2026-12-19 13:25:55', '2026-12-19 14:10:01'),
(8, 1, 'kirana aileina', 'kirana', '$2y$10$0OQGNyas6rCpT7Y3VgXNcuJe56RYQvw.r5tReLEK4OxXeqkmTI1Mq', 'kasir', 1, '2026-12-19 22:09:04', '2026-12-19 14:05:30', '2026-12-19 14:09:04');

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
  ADD KEY `idx_transactions_status_bayar` (`status_bayar`);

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
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `outlets`
--
ALTER TABLE `outlets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transaction_items`
--
ALTER TABLE `transaction_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `transaction_payments`
--
ALTER TABLE `transaction_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transaction_status_logs`
--
ALTER TABLE `transaction_status_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `packages`
--
ALTER TABLE `packages`
  ADD CONSTRAINT `fk_packages_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
