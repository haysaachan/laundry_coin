<?php
declare(strict_types=1);

$pageTitle = 'Data Pelanggan';
$pageSubtitle = 'Kelola data pelanggan beserta rekap riwayat transaksi, total belanja, dan loyalitas 10x';

require_once __DIR__ . '/includes/layout_top.php';

if (!function_exists('ambil_status_loyalitas_pelanggan')) {
    function ambil_status_loyalitas_pelanggan(PDO $pdo, int $idPelanggan, int $siklusSudahDiklaim = 0): array
    {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM transactions
            WHERE customer_id = :id_pelanggan
              AND status_cucian IN ('selesai', 'diambil')
        ");
        $stmt->execute(['id_pelanggan' => $idPelanggan]);
        $jumlahSelesai = (int)$stmt->fetchColumn();

        $siklusDidapat = intdiv($jumlahSelesai, 10);
        $hadiahTersedia = max(0, $siklusDidapat - $siklusSudahDiklaim);
        $progresSiklus = $jumlahSelesai % 10;

        return [
            'jumlah_selesai'  => $jumlahSelesai,
            'siklus_didapat'  => $siklusDidapat,
            'siklus_diklaim'  => $siklusSudahDiklaim,
            'hadiah_tersedia' => $hadiahTersedia,
            'label_progres'   => ($hadiahTersedia > 0 ? 10 : $progresSiklus) . '/10',
        ];
    }
}

$canEditCustomer = can_operate_transaction($authUser);
$canDeleteCustomer = can_manage_master($authUser);
$errors = [];
$editCustomer = null;

$outlets = $pdo->query('SELECT id, kode_outlet, nama_outlet FROM outlets ORDER BY nama_outlet ASC')->fetchAll(PDO::FETCH_ASSOC);
$outletMap = [];
foreach ($outlets as $o) {
    $outletMap[(int)$o['id']] = $o;
}

$defaultOutletId = (int)($authUser['outlet_id'] ?? ($outlets[0]['id'] ?? 0));

if ($canEditCustomer && isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmtE = $pdo->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
        $stmtE->execute(['id' => $editId]);
        $rowE = $stmtE->fetch();
        if ($rowE !== false) {
            $editCustomer = $rowE;
        }
    }
}

function generate_customer_code(PDO $pdo): string
{
    $stmt = $pdo->query('SELECT MAX(id) FROM customers');
    $nextNum = ((int)$stmt->fetchColumn()) + 1;
    return sprintf('PLG-%04d', $nextNum);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('pelanggan.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        if (!$canEditCustomer) {
            set_flash('error', 'Role Anda tidak memiliki akses mengubah data pelanggan.');
            redirect('pelanggan.php');
        }

        $id = (int)($_POST['id'] ?? 0);
        $outletIdRaw = (int)($_POST['outlet_id'] ?? 0);
        $outletId = isset($outletMap[$outletIdRaw]) ? $outletIdRaw : null;
        $nama = trim((string)($_POST['nama'] ?? ''));
        $telepon = trim((string)($_POST['telepon'] ?? ''));
        $alamat = trim((string)($_POST['alamat'] ?? ''));
        $jkRaw = (string)($_POST['jenis_kelamin'] ?? '');
        $jenisKelamin = in_array($jkRaw, ['Laki-laki', 'Perempuan'], true) ? $jkRaw : null;
        $catatan = trim((string)($_POST['catatan'] ?? ''));

        if ($nama === '') {
            $errors[] = 'Nama pelanggan wajib diisi.';
        }
        if ($telepon === '') {
            $errors[] = 'Nomor telepon / WhatsApp wajib diisi.';
        }
        if ($alamat === '') {
            $errors[] = 'Alamat pelanggan wajib diisi.';
        }

        if (empty($errors)) {
            if ($id > 0) {
                $stmt = $pdo->prepare('
                    UPDATE customers
                    SET outlet_id = :outlet_id,
                        nama = :nama,
                        telepon = :telepon,
                        alamat = :alamat,
                        jenis_kelamin = :jk,
                        catatan = :catatan
                    WHERE id = :id
                ');
                $stmt->execute([
                    'outlet_id' => $outletId,
                    'nama'      => $nama,
                    'telepon'   => $telepon,
                    'alamat'    => $alamat,
                    'jk'        => $jenisKelamin,
                    'catatan'   => $catatan !== '' ? $catatan : null,
                    'id'        => $id,
                ]);
                set_flash('success', 'Data pelanggan berhasil diperbarui.');
            } else {
                $kode = generate_customer_code($pdo);
                $stmt = $pdo->prepare('
                    INSERT INTO customers (kode_pelanggan, outlet_id, nama, telepon, alamat, jenis_kelamin, catatan)
                    VALUES (:kode, :outlet_id, :nama, :telepon, :alamat, :jk, :catatan)
                ');
                $stmt->execute([
                    'kode'      => $kode,
                    'outlet_id' => $outletId,
                    'nama'      => $nama,
                    'telepon'   => $telepon,
                    'alamat'    => $alamat,
                    'jk'        => $jenisKelamin,
                    'catatan'   => $catatan !== '' ? $catatan : null,
                ]);
                set_flash('success', 'Pelanggan baru berhasil ditambahkan (' . $kode . ').');
            }
            redirect('pelanggan.php');
        }

        if (!empty($errors)) {
            $editCustomer = [
                'id'            => $id,
                'outlet_id'     => $outletId,
                'nama'          => $nama,
                'telepon'       => $telepon,
                'alamat'        => $alamat,
                'jenis_kelamin' => $jenisKelamin,
                'catatan'       => $catatan,
            ];
        }
    } elseif ($action === 'delete') {
        if (!$canDeleteCustomer) {
            set_flash('error', 'Hanya Admin yang dapat menghapus data pelanggan.');
            redirect('pelanggan.php');
        }
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            try {
                $stmtDel = $pdo->prepare('DELETE FROM customers WHERE id = :id');
                $stmtDel->execute(['id' => $delId]);
                set_flash('success', 'Data pelanggan berhasil dihapus.');
            } catch (PDOException $e) {
                set_flash('error', 'Pelanggan tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
            }
        }
        redirect('pelanggan.php');
    }
}

$detailCustomer = null;
$customerTransactions = [];
$viewCustomerId = (int)($_GET['riwayat'] ?? 0);
if ($viewCustomerId > 0) {
    $stmtDC = $pdo->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
    $stmtDC->execute(['id' => $viewCustomerId]);
    $rowDC = $stmtDC->fetch();
    if ($rowDC !== false) {
        $detailCustomer = $rowDC;
        $stmtTrx = $pdo->prepare('
            SELECT
                t.id,
                t.kode_invoice,
                t.tgl_masuk,
                t.total_bayar,
                t.jumlah_dibayar,
                t.status_cucian,
                t.status_bayar,
                o.nama_outlet,
                COALESCE(SUM(ti.qty), 0) AS total_qty
            FROM transactions t
            INNER JOIN outlets o ON o.id = t.outlet_id
            LEFT JOIN transaction_items ti ON ti.transaction_id = t.id
            WHERE t.customer_id = :cid
            GROUP BY t.id
            ORDER BY t.id DESC
        ');
        $stmtTrx->execute(['cid' => $viewCustomerId]);
        $customerTransactions = $stmtTrx->fetchAll();
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$filterOutlet = (int)($_GET['outlet_id'] ?? 0);
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

$whereSql = ' WHERE 1=1 ';
$params = [];
if ($filterOutlet > 0) {
    $whereSql .= ' AND c.outlet_id = :outlet_id ';
    $params['outlet_id'] = $filterOutlet;
}
if ($search !== '') {
    $whereSql .= ' AND (c.kode_pelanggan LIKE :q1 OR c.nama LIKE :q2 OR c.telepon LIKE :q3) ';
    $like = '%' . $search . '%';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
}

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM customers c' . $whereSql);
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
        c.*,
        o.nama_outlet,
        COUNT(DISTINCT t.id) AS jumlah_transaksi,
        COALESCE(SUM(ti.qty), 0) AS total_qty_cucian,
        COALESCE(SUM(t.total_bayar), 0) AS total_belanja
    FROM customers c
    LEFT JOIN outlets o ON o.id = c.outlet_id
    LEFT JOIN transactions t ON t.customer_id = c.id
    LEFT JOIN transaction_items ti ON ti.transaction_id = t.id
    ' . $whereSql . '
    GROUP BY c.id
    ORDER BY c.id DESC
    LIMIT :limit OFFSET :offset
');
foreach ($params as $k => $v) {
    $listStmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$customers = $listStmt->fetchAll();
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($detailCustomer !== null): ?>
<div class="card" style="border-left: 4px solid var(--pink-500);">
    <div class="card-header">
        <div>
            <h2 class="card-title">
                Riwayat Transaksi Pelanggan: <?= e((string)$detailCustomer['nama']) ?>
                (<?= e((string)$detailCustomer['kode_pelanggan']) ?>)
            </h2>
            <small style="color: var(--ink-muted);">
                Telp: <?= e((string)$detailCustomer['telepon']) ?> • Alamat: <?= e((string)$detailCustomer['alamat']) ?>
            </small>
        </div>
        <a href="pelanggan.php" class="btn btn-outline btn-sm">Tutup Riwayat</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Tanggal Masuk</th>
                    <th>Outlet</th>
                    <th>Total Qty</th>
                    <th>Total Tagihan</th>
                    <th>Status Cucian</th>
                    <th>Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customerTransactions)): ?>
                    <tr><td colspan="7">Pelanggan ini belum memiliki transaksi.</td></tr>
                <?php endif; ?>
                <?php foreach ($customerTransactions as $ct): ?>
                    <tr>
                        <td><a href="transaksi_detail.php?id=<?= (int)$ct['id'] ?>"><strong><?= e((string)$ct['kode_invoice']) ?></strong></a></td>
                        <td><?= e(format_tanggal((string)$ct['tgl_masuk'])) ?></td>
                        <td><?= e((string)$ct['nama_outlet']) ?></td>
                        <td><?= e(format_qty((float)$ct['total_qty'])) ?></td>
                        <td><strong><?= rupiah((int)$ct['total_bayar']) ?></strong></td>
                        <td><span class="badge badge-<?= e((string)$ct['status_cucian']) ?>"><?= e(ucfirst((string)$ct['status_cucian'])) ?></span></td>
                        <td><span class="badge badge-<?= e((string)$ct['status_bayar']) ?>"><?= e(str_replace('_', ' ', (string)$ct['status_bayar'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if ($canEditCustomer): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?= $editCustomer ? 'Edit Data Pelanggan' : 'Registrasi Pelanggan Baru' ?></h2>
        <?php if ($editCustomer): ?>
            <a href="pelanggan.php" class="btn btn-outline btn-sm">Batal Edit</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="pelanggan.php">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editCustomer['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="outlet_id">Cabang / Outlet</label>
                <?php $selectedOutletForm = isset($editCustomer['outlet_id']) ? (int)$editCustomer['outlet_id'] : $defaultOutletId; ?>
                <select id="outlet_id" name="outlet_id" class="form-control">
                    <option value="">-- Umum / Semua Cabang --</option>
                    <?php foreach ($outlets as $o): ?>
                        <option value="<?= (int)$o['id'] ?>" <?= $selectedOutletForm === (int)$o['id'] ? 'selected' : '' ?>>
                            <?= e((string)$o['nama_outlet']) ?> (<?= e((string)$o['kode_outlet']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="nama">Nama Pelanggan</label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    class="form-control"
                    value="<?= e((string)($editCustomer['nama'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="telepon">No. Telepon / WhatsApp</label>
                <input
                    type="text"
                    id="telepon"
                    name="telepon"
                    class="form-control"
                    value="<?= e((string)($editCustomer['telepon'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-control">
                    <?php $jkVal = (string)($editCustomer['jenis_kelamin'] ?? ''); ?>
                    <option value="">-- Opsional --</option>
                    <option value="Laki-laki" <?= $jkVal === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="Perempuan" <?= $jkVal === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>

            <div class="form-group">
                <label for="alamat">Alamat</label>
                <input
                    type="text"
                    id="alamat"
                    name="alamat"
                    class="form-control"
                    value="<?= e((string)($editCustomer['alamat'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="catatan">Catatan Khusus Pelanggan</label>
                <input
                    type="text"
                    id="catatan"
                    name="catatan"
                    class="form-control"
                    placeholder="Contoh: pewangi tertentu / lipat gantung"
                    value="<?= e((string)($editCustomer['catatan'] ?? '')) ?>"
                >
            </div>
        </div>

        <div style="margin-top: 14px; text-align: right;">
            <button type="submit" class="btn btn-blue">
                <?= $editCustomer ? 'Simpan Perubahan' : 'Simpan Pelanggan' ?>
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Pelanggan (<?= $totalRows ?>)</h2>
        <form method="GET" action="pelanggan.php" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <select name="outlet_id" class="form-control" style="width: 190px;">
                <option value="0">Semua Cabang</option>
                <?php foreach ($outlets as $o): ?>
                    <option value="<?= (int)$o['id'] ?>" <?= $filterOutlet === (int)$o['id'] ? 'selected' : '' ?>>
                        <?= e((string)$o['nama_outlet']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input
                type="text"
                name="q"
                class="form-control"
                style="width: 210px;"
                placeholder="Cari kode / nama / telepon..."
                value="<?= e($search) ?>"
            >
            <button type="submit" class="btn btn-outline btn-sm">Cari</button>
            <?php if ($search !== '' || $filterOutlet > 0): ?>
                <a href="pelanggan.php" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Pelanggan</th>
                    <th>Cabang</th>
                    <th>Telepon</th>
                    <th>Loyalitas 10x</th>
                    <th>Total Cucian</th>
                    <th>Total Belanja</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="8">Belum ada data pelanggan.</td></tr>
                <?php endif; ?>
                <?php foreach ($customers as $c): ?>
                    <?php
                    $siklusDiklaim = (int)($c['loyalty_claimed_cycles'] ?? 0);
                    $loyal = ambil_status_loyalitas_pelanggan($pdo, (int)$c['id'], $siklusDiklaim);
                    ?>
                    <tr>
                        <td><strong><?= e((string)$c['kode_pelanggan']) ?></strong></td>
                        <td>
                            <div><strong><?= e((string)$c['nama']) ?></strong></div>
                            <?php if (!empty($c['catatan'])): ?>
                                <small style="color: var(--ink-muted);"><?= e((string)$c['catatan']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e((string)($c['nama_outlet'] ?? 'Umum')) ?></td>
                        <td><?= e((string)$c['telepon']) ?></td>
                        <td>
                            <?php if ($loyal['hadiah_tersedia'] > 0): ?>
                                <span class="badge badge-dibayar">Gift Siap (<?= (int)$loyal['hadiah_tersedia'] ?>x Cuci+Kering 8kg)</span>
                            <?php else: ?>
                                <span><?= e($loyal['label_progres']) ?> selesai</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div><?= (int)$c['jumlah_transaksi'] ?> transaksi</div>
                            <small style="color: var(--ink-muted);"><?= e(format_qty((float)$c['total_qty_cucian'])) ?> unit/kg</small>
                        </td>
                        <td><strong><?= rupiah((int)$c['total_belanja']) ?></strong></td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="pelanggan.php?riwayat=<?= (int)$c['id'] ?>" class="btn btn-outline btn-sm">Riwayat</a>
                                <?php if ($canEditCustomer): ?>
                                    <a href="pelanggan.php?edit=<?= (int)$c['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <?php endif; ?>
                                <?php if ($canDeleteCustomer): ?>
                                    <form method="POST" action="pelanggan.php" onsubmit="return confirm('Hapus pelanggan ini?');" style="display: inline;">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" class="btn btn-pink btn-sm">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div style="margin-top: 14px; display: flex; gap: 6px; flex-wrap: wrap;">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a
                    href="pelanggan.php?page=<?= $p ?>&amp;outlet_id=<?= $filterOutlet ?>&amp;q=<?= urlencode($search) ?>"
                    class="btn btn-sm <?= $p === $page ? 'btn-blue' : 'btn-outline' ?>"
                ><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>