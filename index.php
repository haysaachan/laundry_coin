<?php
declare(strict_types=1);

$pageTitle = 'Dashboard Operasional';
$pageSubtitle = 'Ringkasan cucian, pendapatan lunas, piutang, dan paket terlaris';

require_once __DIR__ . '/includes/layout_top.php';

$ringkasanStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_transaksi,
        SUM(CASE WHEN status_cucian IN ('baru', 'proses') THEN 1 ELSE 0 END) AS cucian_aktif,
        SUM(CASE WHEN status_cucian = 'selesai' THEN 1 ELSE 0 END) AS siap_diambil,
        COALESCE(SUM(CASE WHEN status_bayar = 'dibayar' THEN total_bayar ELSE jumlah_dibayar END), 0) AS kas_masuk,
        COALESCE(SUM(CASE WHEN total_bayar > jumlah_dibayar THEN (total_bayar - jumlah_dibayar) ELSE 0 END), 0) AS total_piutang
    FROM transactions
");
$ringkasan = $ringkasanStmt->fetch() ?: [
    'total_transaksi' => 0,
    'cucian_aktif'    => 0,
    'siap_diambil'    => 0,
    'kas_masuk'       => 0,
    'total_piutang'   => 0,
];

$outletStatsStmt = $pdo->query("
    SELECT
        o.kode_outlet,
        o.nama_outlet,
        COUNT(t.id) AS jumlah_trx,
        COALESCE(SUM(t.total_bayar), 0) AS total_omzet,
        COALESCE(SUM(t.jumlah_dibayar), 0) AS total_terbayar
    FROM outlets o
    LEFT JOIN transactions t ON t.outlet_id = o.id
    GROUP BY o.id, o.kode_outlet, o.nama_outlet
    ORDER BY o.id ASC
");
$outletStats = $outletStatsStmt->fetchAll();

$topPackagesStmt = $pdo->query("
    SELECT
        p.nama_paket,
        p.satuan,
        COALESCE(SUM(ti.qty), 0) AS total_qty,
        COALESCE(SUM(ti.subtotal_item), 0) AS total_nilai
    FROM transaction_items ti
    INNER JOIN packages p ON p.id = ti.package_id
    GROUP BY p.id, p.nama_paket, p.satuan
    ORDER BY total_qty DESC, total_nilai DESC
    LIMIT 5
");
$topPackages = $topPackagesStmt->fetchAll();

$recentTrxStmt = $pdo->query("
    SELECT
        t.id,
        t.kode_invoice,
        t.tgl_masuk,
        t.batas_waktu,
        t.total_bayar,
        t.jumlah_dibayar,
        t.status_cucian,
        t.status_bayar,
        c.nama AS nama_pelanggan,
        o.nama_outlet
    FROM transactions t
    INNER JOIN customers c ON c.id = t.customer_id
    INNER JOIN outlets o ON o.id = t.outlet_id
    ORDER BY t.id DESC
    LIMIT 8
");
$recentTrx = $recentTrxStmt->fetchAll();
?>

<div class="grid-4">
    <div class="stat-box stat-blue">
        <div class="stat-label">Cucian Aktif (Baru / Proses)</div>
        <div class="stat-value"><?= (int)$ringkasan['cucian_aktif'] ?></div>
    </div>

    <div class="stat-box stat-pink">
        <div class="stat-label">Selesai / Siap Diambil</div>
        <div class="stat-value"><?= (int)$ringkasan['siap_diambil'] ?></div>
    </div>

    <div class="stat-box stat-green">
        <div class="stat-label">Total Kas / Pembayaran Masuk</div>
        <div class="stat-value"><?= rupiah((int)$ringkasan['kas_masuk']) ?></div>
    </div>

    <div class="stat-box stat-orange">
        <div class="stat-label">Sisa Piutang / Belum Lunas</div>
        <div class="stat-value"><?= rupiah((int)$ringkasan['total_piutang']) ?></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Performa per Outlet</h2>
            <?php if (can_operate_transaction($authUser)): ?>
                <a href="transaksi_baru.php" class="btn btn-blue btn-sm">+ Buat Transaksi</a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Outlet</th>
                        <th>Trx</th>
                        <th>Omzet</th>
                        <th>Terbayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($outletStats as $os): ?>
                        <tr>
                            <td>
                                <strong><?= e((string)$os['nama_outlet']) ?></strong><br>
                                <small style="color: var(--ink-muted);"><?= e((string)$os['kode_outlet']) ?></small>
                            </td>
                            <td><?= (int)$os['jumlah_trx'] ?></td>
                            <td><strong><?= rupiah((int)$os['total_omzet']) ?></strong></td>
                            <td><?= rupiah((int)$os['total_terbayar']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Paket Layanan Terlaris</h2>
            <a href="paket.php" class="btn btn-outline btn-sm">Kelola Paket</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Paket</th>
                        <th>Total Qty</th>
                        <th>Total Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topPackages)): ?>
                        <tr><td colspan="3">Belum ada item transaksi.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($topPackages as $tp): ?>
                        <tr>
                            <td><strong><?= e((string)$tp['nama_paket']) ?></strong></td>
                            <td><?= e(format_qty((float)$tp['total_qty'], (string)$tp['satuan'])) ?></td>
                            <td><?= rupiah((int)$tp['total_nilai']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Transaksi Terbaru</h2>
        <a href="transaksi.php" class="btn btn-outline btn-sm">Lihat Semua Transaksi</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Invoice</th>
                    <th>Pelanggan</th>
                    <th>Outlet</th>
                    <th>Batas Ambil</th>
                    <th>Total Tagihan</th>
                    <th>Status Cucian</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentTrx)): ?>
                    <tr><td colspan="8">Belum ada transaksi tercatat.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentTrx as $rt): ?>
                    <tr>
                        <td><strong><?= e((string)$rt['kode_invoice']) ?></strong></td>
                        <td><?= e((string)$rt['nama_pelanggan']) ?></td>
                        <td><?= e((string)$rt['nama_outlet']) ?></td>
                        <td><?= e(format_tanggal((string)$rt['batas_waktu'])) ?></td>
                        <td><strong><?= rupiah((int)$rt['total_bayar']) ?></strong></td>
                        <td>
                            <span class="badge badge-<?= e((string)$rt['status_cucian']) ?>">
                                <?= e(ucfirst((string)$rt['status_cucian'])) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?= e((string)$rt['status_bayar']) ?>">
                                <?= e(str_replace('_', ' ', (string)$rt['status_bayar'])) ?>
                            </span>
                        </td>
                        <td>
                            <a href="transaksi_detail.php?id=<?= (int)$rt['id'] ?>" class="btn btn-outline btn-sm">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>