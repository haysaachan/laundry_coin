<?php
declare(strict_types=1);

$pageTitle = 'Laporan & Analitik Operasional';
$pageSubtitle = 'Rekap pendapatan lunas, piutang, performa paket layanan, dan export data transaksi';

require_once __DIR__ . '/includes/layout_top.php';

$outlets = $pdo->query('SELECT id, kode_outlet, nama_outlet FROM outlets ORDER BY nama_outlet ASC')->fetchAll();

$tglMulai = trim((string)($_GET['tgl_mulai'] ?? date('Y-m-01')));
$tglSelesai = trim((string)($_GET['tgl_selesai'] ?? date('Y-m-d')));
$filterOutlet = (int)($_GET['outlet_id'] ?? 0);
$filterStatusCucian = (string)($_GET['status_cucian'] ?? '');
$filterStatusBayar = (string)($_GET['status_bayar'] ?? '');

$dtMulai = DateTime::createFromFormat('Y-m-d', $tglMulai);
$dtSelesai = DateTime::createFromFormat('Y-m-d', $tglSelesai);
if ($dtMulai === false) {
    $tglMulai = date('Y-m-01');
}
if ($dtSelesai === false) {
    $tglSelesai = date('Y-m-d');
}
if ($tglMulai > $tglSelesai) {
    [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
}

$allowedStatusCucian = ['baru', 'proses', 'selesai', 'diambil'];
$allowedStatusBayar = ['belum_dibayar', 'sebagian', 'dibayar'];

$whereSql = ' WHERE DATE(t.tgl_masuk) BETWEEN :tgl_mulai AND :tgl_selesai ';
$params = [
    'tgl_mulai'   => $tglMulai,
    'tgl_selesai' => $tglSelesai,
];

if ($filterOutlet > 0) {
    $whereSql .= ' AND t.outlet_id = :outlet_id ';
    $params['outlet_id'] = $filterOutlet;
}
if (in_array($filterStatusCucian, $allowedStatusCucian, true)) {
    $whereSql .= ' AND t.status_cucian = :status_cucian ';
    $params['status_cucian'] = $filterStatusCucian;
}
if (in_array($filterStatusBayar, $allowedStatusBayar, true)) {
    $whereSql .= ' AND t.status_bayar = :status_bayar ';
    $params['status_bayar'] = $filterStatusBayar;
}

// Ringkasan keuangan & transaksi sesuai filter
$summaryStmt = $pdo->prepare('
    SELECT
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(t.subtotal), 0) AS total_subtotal,
        COALESCE(SUM(t.diskon_rupiah), 0) AS total_diskon,
        COALESCE(SUM(t.biaya_tambahan), 0) AS total_biaya_tambahan,
        COALESCE(SUM(t.total_bayar), 0) AS total_tagihan,
        COALESCE(SUM(t.jumlah_dibayar), 0) AS total_terbayar,
        COALESCE(SUM(CASE WHEN t.total_bayar > t.jumlah_dibayar THEN (t.total_bayar - t.jumlah_dibayar) ELSE 0 END), 0) AS total_piutang
    FROM transactions t
    ' . $whereSql
);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch() ?: [
    'jumlah_transaksi'     => 0,
    'total_subtotal'       => 0,
    'total_diskon'         => 0,
    'total_biaya_tambahan' => 0,
    'total_tagihan'        => 0,
    'total_terbayar'       => 0,
    'total_piutang'        => 0,
];

// Daftar transaksi detail untuk laporan
$rowsStmt = $pdo->prepare('
    SELECT
        t.id,
        t.kode_invoice,
        t.tgl_masuk,
        t.batas_waktu,
        t.subtotal,
        t.diskon_rupiah,
        t.biaya_tambahan,
        t.total_bayar,
        t.jumlah_dibayar,
        t.status_cucian,
        t.status_bayar,
        c.nama AS nama_pelanggan,
        c.telepon AS telp_pelanggan,
        o.nama_outlet,
        u.nama_lengkap AS nama_petugas,
        COALESCE(SUM(ti.qty), 0) AS total_qty
    FROM transactions t
    INNER JOIN customers c ON c.id = t.customer_id
    INNER JOIN outlets o ON o.id = t.outlet_id
    INNER JOIN users u ON u.id = t.user_id
    LEFT JOIN transaction_items ti ON ti.transaction_id = t.id
    ' . $whereSql . '
    GROUP BY t.id
    ORDER BY t.id DESC
');
$rowsStmt->execute($params);
$reportRows = $rowsStmt->fetchAll();

// Performa paket layanan pada periode & outlet yang sama
$pkgWhereSql = ' WHERE DATE(t.tgl_masuk) BETWEEN :tgl_mulai AND :tgl_selesai ';
$pkgParams = [
    'tgl_mulai'   => $tglMulai,
    'tgl_selesai' => $tglSelesai,
];
if ($filterOutlet > 0) {
    $pkgWhereSql .= ' AND t.outlet_id = :outlet_id ';
    $pkgParams['outlet_id'] = $filterOutlet;
}
if (in_array($filterStatusCucian, $allowedStatusCucian, true)) {
    $pkgWhereSql .= ' AND t.status_cucian = :status_cucian ';
    $pkgParams['status_cucian'] = $filterStatusCucian;
}
if (in_array($filterStatusBayar, $allowedStatusBayar, true)) {
    $pkgWhereSql .= ' AND t.status_bayar = :status_bayar ';
    $pkgParams['status_bayar'] = $filterStatusBayar;
}

$pkgPerfStmt = $pdo->prepare('
    SELECT
        p.nama_paket,
        p.jenis,
        p.satuan,
        COUNT(DISTINCT ti.transaction_id) AS jumlah_trx,
        COALESCE(SUM(ti.qty), 0) AS total_qty,
        COALESCE(SUM(ti.subtotal_item), 0) AS total_penjualan
    FROM transaction_items ti
    INNER JOIN transactions t ON t.id = ti.transaction_id
    INNER JOIN packages p ON p.id = ti.package_id
    ' . $pkgWhereSql . '
    GROUP BY p.id, p.nama_paket, p.jenis, p.satuan
    ORDER BY total_penjualan DESC, total_qty DESC
');
$pkgPerfStmt->execute($pkgParams);
$pkgPerformance = $pkgPerfStmt->fetchAll();

$exportQuery = http_build_query([
    'tgl_mulai'     => $tglMulai,
    'tgl_selesai'   => $tglSelesai,
    'outlet_id'     => $filterOutlet,
    'status_cucian' => $filterStatusCucian,
    'status_bayar'  => $filterStatusBayar,
]);
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Filter Periode &amp; Kriteria Laporan</h2>
        <div class="no-print" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="export_laporan.php?<?= e($exportQuery) ?>&amp;format=csv" class="btn btn-orange btn-sm">
                Export CSV
            </a>
            <a href="export_laporan.php?<?= e($exportQuery) ?>&amp;format=xls" class="btn btn-pink btn-sm">
                Export Excel (.xls)
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">
                Cetak Laporan
            </button>
        </div>
    </div>

    <form method="GET" action="laporan.php" class="form-grid no-print">
        <div class="form-group">
            <label for="tgl_mulai">Tanggal Mulai</label>
            <input type="date" id="tgl_mulai" name="tgl_mulai" class="form-control" value="<?= e($tglMulai) ?>" required>
        </div>

        <div class="form-group">
            <label for="tgl_selesai">Tanggal Selesai</label>
            <input type="date" id="tgl_selesai" name="tgl_selesai" class="form-control" value="<?= e($tglSelesai) ?>" required>
        </div>

        <div class="form-group">
            <label for="outlet_id">Outlet</label>
            <select id="outlet_id" name="outlet_id" class="form-control">
                <option value="0">Semua Outlet</option>
                <?php foreach ($outlets as $o): ?>
                    <option value="<?= (int)$o['id'] ?>" <?= $filterOutlet === (int)$o['id'] ? 'selected' : '' ?>>
                        <?= e((string)$o['nama_outlet']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="status_cucian">Status Cucian</label>
            <select id="status_cucian" name="status_cucian" class="form-control">
                <option value="">Semua Status Cucian</option>
                <?php foreach ($allowedStatusCucian as $sc): ?>
                    <option value="<?= e($sc) ?>" <?= $filterStatusCucian === $sc ? 'selected' : '' ?>>
                        <?= e(ucfirst($sc)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="status_bayar">Status Pembayaran</label>
            <select id="status_bayar" name="status_bayar" class="form-control">
                <option value="">Semua Status Bayar</option>
                <?php foreach ($allowedStatusBayar as $sb): ?>
                    <option value="<?= e($sb) ?>" <?= $filterStatusBayar === $sb ? 'selected' : '' ?>>
                        <?= e(str_replace('_', ' ', ucfirst($sb))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="justify-content: flex-end;">
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-blue btn-sm">Tampilkan Laporan</button>
                <a href="laporan.php" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </div>
    </form>
</div>

<div class="grid-4">
    <div class="stat-box stat-blue">
        <div class="stat-label">Jumlah Transaksi</div>
        <div class="stat-value"><?= (int)$summary['jumlah_transaksi'] ?></div>
    </div>

    <div class="stat-box stat-green">
        <div class="stat-label">Pendapatan Terbayar</div>
        <div class="stat-value"><?= rupiah((int)$summary['total_terbayar']) ?></div>
    </div>

    <div class="stat-box stat-orange">
        <div class="stat-label">Sisa Piutang / Belum Lunas</div>
        <div class="stat-value"><?= rupiah((int)$summary['total_piutang']) ?></div>
    </div>

    <div class="stat-box stat-pink">
        <div class="stat-label">Total Tagihan Kotor/Bersih</div>
        <div class="stat-value"><?= rupiah((int)$summary['total_tagihan']) ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Performa Paket Layanan (Periode <?= e($tglMulai) ?> s.d. <?= e($tglSelesai) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Paket</th>
                    <th>Jenis</th>
                    <th>Jumlah Trx</th>
                    <th>Total Volume / Qty</th>
                    <th>Total Nilai Penjualan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pkgPerformance)): ?>
                    <tr><td colspan="5">Belum ada data item paket pada periode ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($pkgPerformance as $pp): ?>
                    <tr>
                        <td><strong><?= e((string)$pp['nama_paket']) ?></strong></td>
                        <td><?= e(strtoupper(str_replace('_', ' ', (string)$pp['jenis']))) ?></td>
                        <td><?= (int)$pp['jumlah_trx'] ?></td>
                        <td><?= e(format_qty((float)$pp['total_qty'], (string)$pp['satuan'])) ?></td>
                        <td><strong><?= rupiah((int)$pp['total_penjualan']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Rincian Transaksi (<?= count($reportRows) ?> Data)</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal Masuk</th>
                    <th>Kode Invoice</th>
                    <th>Outlet</th>
                    <th>Pelanggan</th>
                    <th>Qty</th>
                    <th>Total Bayar</th>
                    <th>Terbayar</th>
                    <th>Sisa</th>
                    <th>Cucian</th>
                    <th>Bayar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reportRows)): ?>
                    <tr><td colspan="10">Tidak ada transaksi ditemukan untuk filter ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($reportRows as $row): ?>
                    <?php $sisaRow = max(0, (int)$row['total_bayar'] - (int)$row['jumlah_dibayar']); ?>
                    <tr>
                        <td><?= e(format_tanggal((string)$row['tgl_masuk'], 'd-m-Y H:i')) ?></td>
                        <td>
                            <a href="transaksi_detail.php?id=<?= (int)$row['id'] ?>">
                                <strong><?= e((string)$row['kode_invoice']) ?></strong>
                            </a>
                        </td>
                        <td><?= e((string)$row['nama_outlet']) ?></td>
                        <td><?= e((string)$row['nama_pelanggan']) ?></td>
                        <td><?= e(format_qty((float)$row['total_qty'])) ?></td>
                        <td><strong><?= rupiah((int)$row['total_bayar']) ?></strong></td>
                        <td><?= rupiah((int)$row['jumlah_dibayar']) ?></td>
                        <td><?= rupiah($sisaRow) ?></td>
                        <td>
                            <span class="badge badge-<?= e((string)$row['status_cucian']) ?>">
                                <?= e(ucfirst((string)$row['status_cucian'])) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?= e((string)$row['status_bayar']) ?>">
                                <?= e(str_replace('_', ' ', (string)$row['status_bayar'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>