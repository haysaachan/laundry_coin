<?php
declare(strict_types=1);

$pageTitle = 'Daftar Transaksi';
$pageSubtitle = 'Pantau seluruh transaksi cucian, status proses, dan status pembayaran';

require_once __DIR__ . '/includes/layout_top.php';

$outlets = $pdo->query('SELECT id, nama_outlet FROM outlets ORDER BY nama_outlet ASC')->fetchAll(PDO::FETCH_ASSOC);

$filterOutlet = (int)($_GET['outlet_id'] ?? 0);
$filterStatusCucian = trim((string)($_GET['status_cucian'] ?? ''));
$rawStatusBayar = strtolower(trim((string)($_GET['status_bayar'] ?? '')));
$search = trim((string)($_GET['q'] ?? ''));
$perPage = 12;
$page = max(1, (int)($_GET['page'] ?? 1));

$allowedStatusCucian = ['baru', 'proses', 'selesai', 'diambil'];

// Normalisasi alias nilai status bayar agar cocok dengan ENUM DB/form
$statusBayarMap = [
    'belum_dibayar' => 'belum_dibayar',
    'belum_bayar'   => 'belum_dibayar',
    'belum dibayar' => 'belum_dibayar',
    'sebagian'      => 'sebagian',
    'dibayar'       => 'dibayar',
    'lunas'         => 'dibayar',
];
$filterStatusBayar = $statusBayarMap[$rawStatusBayar] ?? '';
$allowedStatusBayar = ['belum_dibayar', 'sebagian', 'dibayar'];

$whereSql = ' WHERE 1=1 ';
$params = [];

if ($filterOutlet > 0) {
    $whereSql .= ' AND t.outlet_id = :outlet_id ';
    $params['outlet_id'] = $filterOutlet;
}
if (in_array($filterStatusCucian, $allowedStatusCucian, true)) {
    $whereSql .= ' AND t.status_cucian = :status_cucian ';
    $params['status_cucian'] = $filterStatusCucian;
}
if ($filterStatusBayar !== '' && in_array($filterStatusBayar, $allowedStatusBayar, true)) {
    if ($filterStatusBayar === 'belum_dibayar') {
        $whereSql .= " AND t.status_bayar IN ('belum_dibayar', 'belum_bayar') ";
    } else {
        $whereSql .= ' AND t.status_bayar = :status_bayar ';
        $params['status_bayar'] = $filterStatusBayar;
    }
}
if ($search !== '') {
    $whereSql .= ' AND (t.kode_invoice LIKE :q1 OR c.nama LIKE :q2 OR c.telepon LIKE :q3) ';
    $like = '%' . $search . '%';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
}

$countStmt = $pdo->prepare('
    SELECT COUNT(*)
    FROM transactions t
    INNER JOIN customers c ON c.id = t.customer_id
    ' . $whereSql
);
foreach ($params as $k => $v) {
    $countStmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$countStmt->execute();
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare('
    SELECT
        t.*,
        c.nama AS nama_pelanggan,
        c.telepon AS telp_pelanggan,
        o.nama_outlet,
        COALESCE(SUM(ti.qty), 0) AS total_qty
    FROM transactions t
    INNER JOIN customers c ON c.id = t.customer_id
    INNER JOIN outlets o ON o.id = t.outlet_id
    LEFT JOIN transaction_items ti ON ti.transaction_id = t.id
    ' . $whereSql . '
    GROUP BY t.id
    ORDER BY t.id DESC
    LIMIT :limit OFFSET :offset
');
foreach ($params as $k => $v) {
    $listStmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$transactions = $listStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Transaksi Laundry (<?= $totalRows ?>)</h2>
        <?php if (can_operate_transaction($authUser)): ?>
            <a href="transaksi_baru.php" class="btn btn-blue btn-sm">+ Buat Transaksi Baru</a>
        <?php endif; ?>
    </div>

    <form method="GET" action="transaksi.php" class="form-grid" style="margin-bottom: 16px;">
        <div class="form-group">
            <label for="q">Cari Invoice / Pelanggan / Telp</label>
            <input
                type="text"
                id="q"
                name="q"
                class="form-control"
                value="<?= e($search) ?>"
                placeholder="INV/... atau nama pelanggan"
            >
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
                <button type="submit" class="btn btn-outline btn-sm">Terapkan Filter</button>
                <a href="transaksi.php" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Pelanggan</th>
                    <th>Outlet</th>
                    <th>Masuk / Batas Ambil</th>
                    <th>Qty</th>
                    <th>Total / Terbayar</th>
                    <th>Status Cucian</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="9">Tidak ada transaksi yang sesuai filter.</td></tr>
                <?php endif; ?>
                <?php foreach ($transactions as $t): ?>
                    <?php $sisa = max(0, (int)$t['total_bayar'] - (int)$t['jumlah_dibayar']); ?>
                    <tr>
                        <td><strong><?= e((string)$t['kode_invoice']) ?></strong></td>
                        <td>
                            <div><strong><?= e((string)$t['nama_pelanggan']) ?></strong></div>
                            <small style="color: var(--ink-muted);"><?= e((string)$t['telp_pelanggan']) ?></small>
                        </td>
                        <td><?= e((string)$t['nama_outlet']) ?></td>
                        <td>
                            <div>Masuk: <?= e(format_tanggal((string)$t['tgl_masuk'], 'd-m-Y')) ?></div>
                            <small style="color: var(--ink-muted);">Ambil: <?= e(format_tanggal((string)$t['batas_waktu'], 'd-m-Y H:i')) ?></small>
                        </td>
                        <td><?= e(format_qty((float)$t['total_qty'])) ?></td>
                        <td>
                            <div><strong><?= rupiah((int)$t['total_bayar']) ?></strong></div>
                            <?php if ($sisa > 0): ?>
                                <small style="color: var(--orange-700);">Sisa: <?= rupiah($sisa) ?></small>
                            <?php else: ?>
                                <small style="color: var(--emerald-700);">Lunas</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= e((string)$t['status_cucian']) ?>">
                                <?= e(ucfirst((string)$t['status_cucian'])) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?= e((string)$t['status_bayar']) ?>">
                                <?= e(str_replace('_', ' ', (string)$t['status_bayar'])) ?>
                            </span>
                        </td>
                        <td>
                            <a href="transaksi_detail.php?id=<?= (int)$t['id'] ?>" class="btn btn-blue btn-sm">Detail &amp; Proses</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div style="margin-top: 14px; display: flex; gap: 6px; flex-wrap: wrap;">
            <?php
            $queryBase = [
                'outlet_id'     => $filterOutlet,
                'status_cucian' => $filterStatusCucian,
                'status_bayar'  => $filterStatusBayar,
                'q'             => $search,
            ];
            ?>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php $queryBase['page'] = $p; ?>
                <a
                    href="transaksi.php?<?= e(http_build_query($queryBase)) ?>"
                    class="btn btn-sm <?= $p === $page ? 'btn-blue' : 'btn-outline' ?>"
                ><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>