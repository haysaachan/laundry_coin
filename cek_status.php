<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

start_secure_session();

$kodeInvoice = trim((string)($_GET['invoice'] ?? ''));
$telepon = trim((string)($_GET['telepon'] ?? ''));
$results = [];
$searched = ($kodeInvoice !== '' || $telepon !== '');

if ($searched) {
    $sql = '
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
        WHERE 1=1
    ';
    $params = [];

    if ($kodeInvoice !== '') {
        $sql .= ' AND t.kode_invoice = :invoice ';
        $params['invoice'] = $kodeInvoice;
    }
    if ($telepon !== '') {
        $sql .= ' AND c.telepon = :telepon ';
        $params['telepon'] = $telepon;
    }

    $sql .= ' ORDER BY t.id DESC LIMIT 10';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Cucian — Laundry Management</title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="content-body" style="max-width: 880px; margin: 24px auto;">
    <div class="card">
        <div class="card-header">
            <div>
                <h1 class="card-title" style="font-size: 18px; color: var(--blue-700);">Cek Status Cucian Pelanggan</h1>
                <small style="color: var(--ink-muted);">Masukkan kode invoice atau nomor telepon yang terdaftar saat transaksi</small>
            </div>
            <a href="login.php" class="btn btn-outline btn-sm">Login Petugas</a>
        </div>

        <form method="GET" action="cek_status.php" class="form-grid">
            <div class="form-group">
                <label for="invoice">Kode Invoice</label>
                <input
                    type="text"
                    id="invoice"
                    name="invoice"
                    class="form-control"
                    value="<?= e($kodeInvoice) ?>"
                    placeholder="Contoh: INV/OUT-DPS/20261219/0001"
                >
            </div>
            <div class="form-group">
                <label for="telepon">Nomor Telepon / WA</label>
                <input
                    type="text"
                    id="telepon"
                    name="telepon"
                    class="form-control"
                    value="<?= e($telepon) ?>"
                    placeholder="Contoh: 085237001101"
                >
            </div>
            <div class="form-group" style="justify-content: flex-end;">
                <button type="submit" class="btn btn-blue">Cek Status</button>
            </div>
        </form>
    </div>

    <?php if ($searched): ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Hasil Pencarian (<?= count($results) ?>)</h2>
            </div>

            <?php if (empty($results)): ?>
                <div class="alert alert-warning" style="margin-bottom: 0;">
                    Data cucian tidak ditemukan. Pastikan kode invoice atau nomor telepon sudah sesuai.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode Invoice</th>
                                <th>Pelanggan</th>
                                <th>Outlet</th>
                                <th>Batas Ambil</th>
                                <th>Status Cucian</th>
                                <th>Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $r): ?>
                                <?php $sisa = max(0, (int)$r['total_bayar'] - (int)$r['jumlah_dibayar']); ?>
                                <tr>
                                    <td><strong><?= e((string)$r['kode_invoice']) ?></strong></td>
                                    <td><?= e((string)$r['nama_pelanggan']) ?></td>
                                    <td><?= e((string)$r['nama_outlet']) ?></td>
                                    <td><?= e(format_tanggal((string)$r['batas_waktu'])) ?></td>
                                    <td>
                                        <span class="badge badge-<?= e((string)$r['status_cucian']) ?>">
                                            <?= e(ucfirst((string)$r['status_cucian'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= e((string)$r['status_bayar']) ?>">
                                            <?= e(str_replace('_', ' ', (string)$r['status_bayar'])) ?>
                                        </span>
                                        <?php if ($sisa > 0): ?>
                                            <div><small style="color: var(--orange-700);">Sisa: <?= rupiah($sisa) ?></small></div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>