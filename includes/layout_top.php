<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../config/database.php';

$authUser = require_login();
$flash = get_flash();
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? 'Sistem Pendataan & Manajemen Transaksi Laundry UMKM';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Laundry Management</title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="app-wrapper">
    <aside class="sidebar no-print">
        <div class="brand-card">
            <div class="brand-name">Laundry Management</div>
            <div class="brand-desc">UMKM Multi-Outlet &amp; Transaksi</div>
        </div>

        <a href="index.php" class="nav-item <?= $currentScript === 'index.php' ? 'active' : '' ?>">
            <span>Dashboard</span>
        </a>

        <div class="nav-section">Operasional Transaksi</div>
        <?php if (can_operate_transaction($authUser)): ?>
            <a href="transaksi_baru.php" class="nav-item <?= $currentScript === 'transaksi_baru.php' ? 'active' : '' ?>">
                <span>+ Buat Transaksi</span>
            </a>
        <?php endif; ?>
        <a href="transaksi.php" class="nav-item <?= $currentScript === 'transaksi.php' ? 'active' : '' ?>">
            <span>Daftar Transaksi</span>
        </a>
        <a href="laporan.php" class="nav-item <?= $currentScript === 'laporan.php' ? 'active' : '' ?>">
            <span>Laporan &amp; Analitik</span>
        </a>

        <div class="nav-section">Data Master</div>
        <a href="pelanggan.php" class="nav-item <?= $currentScript === 'pelanggan.php' ? 'active' : '' ?>">
            <span>Data Pelanggan</span>
        </a>
        <a href="paket.php" class="nav-item <?= $currentScript === 'paket.php' ? 'active' : '' ?>">
            <span>Paket Layanan</span>
        </a>
        <?php if (can_manage_master($authUser)): ?>
            <a href="outlet.php" class="nav-item <?= $currentScript === 'outlet.php' ? 'active' : '' ?>">
                <span>Data Outlet</span>
            </a>
            <a href="pengguna.php" class="nav-item <?= $currentScript === 'pengguna.php' ? 'active' : '' ?>">
                <span>Pengguna Akun</span>
            </a>
        <?php endif; ?>

        <div class="nav-section">Layanan Publik</div>
        <a href="cek_status.php" target="_blank" rel="noopener" class="nav-item">
            <span>Cek Status Cucian</span>
        </a>

        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item" style="color: var(--pink-700); font-weight: 700;">
                <span>Keluar (Logout)</span>
            </a>
        </div>
    </aside>

    <div class="main-container">
        <header class="topbar no-print">
            <div class="topbar-left">
                <h1 class="page-title"><?= e($pageTitle) ?></h1>
                <div class="page-subtitle"><?= e($pageSubtitle) ?></div>
            </div>
            <div class="topbar-right">
                <span class="outlet-pill"><?= e($authUser['nama_outlet'] ?? 'Outlet') ?></span>
                <span class="user-pill">
                    <?= e($authUser['nama_lengkap'] ?? 'User') ?> (<?= e(strtoupper((string)($authUser['role'] ?? ''))) ?>)
                </span>
            </div>
        </header>

        <main class="content-body">
            <?php if ($flash !== null): ?>
                <?php
                $flashType = in_array($flash['type'] ?? '', ['success', 'error', 'warning'], true)
                    ? $flash['type']
                    : 'success';
                ?>
                <div class="alert alert-<?= e($flashType) ?>">
                    <?= e($flash['message'] ?? '') ?>
                </div>
            <?php endif; ?>