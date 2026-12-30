<?php
declare(strict_types=1);

$pageTitle = 'Riwayat Log Status Cucian';
$pageSubtitle = 'Audit trail perubahan status cucian (baru, proses, selesai, diambil) per petugas';

require_once __DIR__ . '/includes/layout_top.php';
require_role(['super_admin', 'admin', 'kasir', 'owner']);

$trxFilter = (int)($_GET['transaction_id'] ?? 0);
$searchInvoice = trim((string)($_GET['invoice'] ?? ''));
$filterStatus = (string)($_GET['status_baru'] ?? '');
$allowedStatus = ['baru', 'proses', 'selesai', 'diambil'];

$whereSql = ' WHERE 1=1 ';
$params = [];

if ($trxFilter > 0) {
    $whereSql .= ' AND l.transaction_id = :transaction_id ';
    $params['transaction_id'] = $trxFilter;
}
if ($searchInvoice !== '') {
    $whereSql .= ' AND t.kode_invoice LIKE :invoice ';
    $params['invoice'] = '%' . $searchInvoice . '%';
}
if (in_array($filterStatus, $allowedStatus, true)) {
    $whereSql .= ' AND l.status_baru = :status_baru ';
    $params['status_baru'] = $filterStatus;
}

$stmt = $pdo->prepare('
    SELECT
        l.id,
        l.transaction_id,
        l.status_lama,
        l.status_baru,
        l.catatan_log,
        l.created_at,
        t.kode_invoice,
        c.nama AS nama_pelanggan,
        o.nama_outlet,
        u.nama_lengkap AS nama_petugas,
        u.role AS role_petugas
    FROM transaction_status_logs l
    INNER JOIN transactions t ON t.id = l.transaction_id
    INNER JOIN customers c ON c.id = t.customer_id
    INNER JOIN outlets o ON o.id = t.outlet_id
    LEFT JOIN users u ON u.id = l.user_id
    ' . $whereSql . '
    ORDER BY l.id DESC
    LIMIT 100
');
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Log Perubahan Status Cucian (Maks. 100 Log Terbaru)</h2>
        <a href="transaksi.php" class="btn btn-outline btn-sm">Ke Daftar Transaksi</a>
    </div>

    <form method="GET" action="riwayat_status.php" class="form-grid" style="margin-bottom: 16px;">
        <?php if ($trxFilter > 0): ?>
            <input type="hidden" name="transaction_id" value="<?= $trxFilter ?>">
        <?php endif; ?>
        <div class="form-group">
            <label for="invoice">Cari Kode Invoice</label>
            <input
                type="text"
                id="invoice"
                name="invoice"
                class="form-control"
                value="<?= e($searchInvoice) ?>"
                placeholder="INV/..."
            >
        </div>
        <div class="form-group">
            <label for="status_baru">Status Baru</label>
            <select id="status_baru" name="status_baru" class="form-control">
                <option value="">Semua Status</option>
                <?php foreach ($allowedStatus as $st): ?>
                    <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>>
                        <?= e(ucfirst($st)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="justify-content: flex-end;">
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-blue btn-sm">Filter Log</button>
                <a href="riwayat_status.php" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode Invoice</th>
                    <th>Pelanggan &amp; Outlet</th>
                    <th>Perubahan Status</th>
                    <th>Petugas</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6">Belum ada riwayat perubahan status.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $lg): ?>
                    <tr>
                        <td><?= e(format_tanggal((string)$lg['created_at'])) ?></td>
                        <td>
                            <a href="transaksi_detail.php?id=<?= (int)$lg['transaction_id'] ?>">
                                <strong><?= e((string)$lg['kode_invoice']) ?></strong>
                            </a>
                        </td>
                        <td>
                            <div><?= e((string)$lg['nama_pelanggan']) ?></div>
                            <small style="color: var(--ink-muted);"><?= e((string)$lg['nama_outlet']) ?></small>
                        </td>
                        <td>
                            <?= e((string)($lg['status_lama'] ?? 'awal')) ?> &rarr;
                            <span class="badge badge-<?= e((string)$lg['status_baru']) ?>">
                                <?= e(ucfirst((string)$lg['status_baru'])) ?>
                            </span>
                        </td>
                        <td>
                            <div><?= e((string)($lg['nama_petugas'] ?? 'Sistem')) ?></div>
                            <?php if (!empty($lg['role_petugas'])): ?>
                                <small style="color: var(--ink-muted);"><?= e(strtoupper((string)$lg['role_petugas'])) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e((string)($lg['catatan_log'] ?? '-')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>