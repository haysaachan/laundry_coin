<?php
declare(strict_types=1);

$pageTitle = 'Paket Layanan Laundry';
$pageSubtitle = 'Kelola jenis layanan, satuan, tarif harga, dan estimasi waktu selesai';

require_once __DIR__ . '/includes/layout_top.php';

$canManage = can_manage_master($authUser);
$errors = [];
$editPackage = null;

$allowedJenis = ['kiloan', 'satuan', 'selimut', 'bed_cover', 'express', 'lain'];
$allowedSatuan = ['kg', 'pcs'];

$outletsStmt = $pdo->query('SELECT id, kode_outlet, nama_outlet FROM outlets ORDER BY nama_outlet ASC');
$allOutlets = $outletsStmt->fetchAll();

if ($canManage && isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmtE = $pdo->prepare('SELECT * FROM packages WHERE id = :id LIMIT 1');
        $stmtE->execute(['id' => $editId]);
        $rowE = $stmtE->fetch();
        if ($rowE !== false) {
            $editPackage = $rowE;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('paket.php');
    }

    if (!$canManage) {
        set_flash('error', 'Hanya Admin yang dapat menambah, mengubah, atau menghapus paket layanan.');
        redirect('paket.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $outletId = (int)($_POST['outlet_id'] ?? 0);
        $jenis = (string)($_POST['jenis'] ?? 'kiloan');
        $namaPaket = trim((string)($_POST['nama_paket'] ?? ''));
        $satuan = (string)($_POST['satuan'] ?? 'kg');
        $harga = (int)($_POST['harga'] ?? 0);
        $estimasiHari = (int)($_POST['estimasi_hari'] ?? 2);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($outletId <= 0) {
            $errors[] = 'Outlet wajib dipilih.';
        }
        if (!in_array($jenis, $allowedJenis, true)) {
            $errors[] = 'Jenis paket tidak valid.';
        }
        if ($namaPaket === '') {
            $errors[] = 'Nama paket wajib diisi.';
        }
        if (!in_array($satuan, $allowedSatuan, true)) {
            $errors[] = 'Satuan paket harus kg atau pcs.';
        }
        if ($harga <= 0) {
            $errors[] = 'Harga paket harus lebih dari 0.';
        }
        if ($estimasiHari < 1 || $estimasiHari > 30) {
            $errors[] = 'Estimasi hari harus antara 1 sampai 30 hari.';
        }

        if (empty($errors)) {
            if ($id > 0) {
                $stmt = $pdo->prepare('
                    UPDATE packages
                    SET outlet_id = :outlet_id,
                        jenis = :jenis,
                        nama_paket = :nama_paket,
                        satuan = :satuan,
                        harga = :harga,
                        estimasi_hari = :estimasi_hari,
                        is_active = :is_active
                    WHERE id = :id
                ');
                $stmt->execute([
                    'outlet_id'     => $outletId,
                    'jenis'         => $jenis,
                    'nama_paket'    => $namaPaket,
                    'satuan'        => $satuan,
                    'harga'         => $harga,
                    'estimasi_hari' => $estimasiHari,
                    'is_active'     => $isActive,
                    'id'            => $id,
                ]);
                set_flash('success', 'Paket layanan berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO packages (outlet_id, jenis, nama_paket, satuan, harga, estimasi_hari, is_active)
                    VALUES (:outlet_id, :jenis, :nama_paket, :satuan, :harga, :estimasi_hari, :is_active)
                ');
                $stmt->execute([
                    'outlet_id'     => $outletId,
                    'jenis'         => $jenis,
                    'nama_paket'    => $namaPaket,
                    'satuan'        => $satuan,
                    'harga'         => $harga,
                    'estimasi_hari' => $estimasiHari,
                    'is_active'     => $isActive,
                ]);
                set_flash('success', 'Paket layanan baru berhasil ditambahkan.');
            }
            redirect('paket.php');
        }

        if (!empty($errors)) {
            $editPackage = [
                'id'            => $id,
                'outlet_id'     => $outletId,
                'jenis'         => $jenis,
                'nama_paket'    => $namaPaket,
                'satuan'        => $satuan,
                'harga'         => $harga,
                'estimasi_hari' => $estimasiHari,
                'is_active'     => $isActive,
            ];
        }
    } elseif ($action === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            try {
                $stmtDel = $pdo->prepare('DELETE FROM packages WHERE id = :id');
                $stmtDel->execute(['id' => $delId]);
                set_flash('success', 'Paket layanan berhasil dihapus.');
            } catch (PDOException $e) {
                set_flash('error', 'Paket tidak dapat dihapus karena sudah tercatat pada item transaksi.');
            }
        }
        redirect('paket.php');
    }
}

$filterJenis = (string)($_GET['jenis'] ?? '');
$filterOutlet = (int)($_GET['outlet_id'] ?? 0);
$search = trim((string)($_GET['q'] ?? ''));
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

$whereSql = ' WHERE 1=1 ';
$params = [];

if (in_array($filterJenis, $allowedJenis, true)) {
    $whereSql .= ' AND p.jenis = :jenis ';
    $params['jenis'] = $filterJenis;
}
if ($filterOutlet > 0) {
    $whereSql .= ' AND p.outlet_id = :outlet_id ';
    $params['outlet_id'] = $filterOutlet;
}
if ($search !== '') {
    $whereSql .= ' AND p.nama_paket LIKE :q ';
    $params['q'] = '%' . $search . '%';
}

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM packages p' . $whereSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare('
    SELECT p.*, o.nama_outlet
    FROM packages p
    INNER JOIN outlets o ON o.id = p.outlet_id
    ' . $whereSql . '
    ORDER BY p.id DESC
    LIMIT :limit OFFSET :offset
');
foreach ($params as $k => $v) {
    $listStmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$packages = $listStmt->fetchAll();
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($canManage): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?= $editPackage ? 'Edit Paket Layanan' : 'Tambah Paket Layanan Baru' ?></h2>
        <?php if ($editPackage): ?>
            <a href="paket.php" class="btn btn-outline btn-sm">Batal Edit</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="paket.php">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editPackage['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="outlet_id">Outlet</label>
                <select id="outlet_id" name="outlet_id" class="form-control" required>
                    <?php $selectedOutlet = (int)($editPackage['outlet_id'] ?? $authUser['outlet_id']); ?>
                    <?php foreach ($allOutlets as $o): ?>
                        <option value="<?= (int)$o['id'] ?>" <?= (int)$o['id'] === $selectedOutlet ? 'selected' : '' ?>>
                            <?= e((string)$o['nama_outlet']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="jenis">Jenis Layanan</label>
                <select id="jenis" name="jenis" class="form-control" required>
                    <?php $selectedJenis = (string)($editPackage['jenis'] ?? 'kiloan'); ?>
                    <?php foreach ($allowedJenis as $j): ?>
                        <option value="<?= e($j) ?>" <?= $selectedJenis === $j ? 'selected' : '' ?>>
                            <?= e(strtoupper(str_replace('_', ' ', $j))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="nama_paket">Nama Paket</label>
                <input
                    type="text"
                    id="nama_paket"
                    name="nama_paket"
                    class="form-control"
                    placeholder="Contoh: Cuci Komplit Kiloan"
                    value="<?= e((string)($editPackage['nama_paket'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="satuan">Satuan</label>
                <select id="satuan" name="satuan" class="form-control" required>
                    <?php $selectedSatuan = (string)($editPackage['satuan'] ?? 'kg'); ?>
                    <option value="kg" <?= $selectedSatuan === 'kg' ? 'selected' : '' ?>>kg (Kilogram)</option>
                    <option value="pcs" <?= $selectedSatuan === 'pcs' ? 'selected' : '' ?>>pcs (Potong/Unit)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="harga">Tarif Harga (Rp)</label>
                <input
                    type="number"
                    id="harga"
                    name="harga"
                    class="form-control"
                    min="500"
                    step="500"
                    value="<?= e((string)($editPackage['harga'] ?? '7000')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="estimasi_hari">Estimasi Selesai (Hari)</label>
                <input
                    type="number"
                    id="estimasi_hari"
                    name="estimasi_hari"
                    class="form-control"
                    min="1"
                    max="30"
                    value="<?= e((string)($editPackage['estimasi_hari'] ?? '2')) ?>"
                    required
                >
            </div>
        </div>

        <div style="margin-top: 12px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    <?= (!isset($editPackage['is_active']) || (int)$editPackage['is_active'] === 1) ? 'checked' : '' ?>
                >
                Paket Aktif Ditawarkan
            </label>

            <button type="submit" class="btn btn-orange">
                <?= $editPackage ? 'Simpan Perubahan Paket' : 'Simpan Paket Layanan' ?>
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Paket Layanan (<?= $totalRows ?>)</h2>
    </div>

    <form method="GET" action="paket.php" class="form-grid" style="margin-bottom: 14px;">
        <div class="form-group">
            <label for="fq">Cari Nama Paket</label>
            <input type="text" id="fq" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Nama paket...">
        </div>
        <div class="form-group">
            <label for="fjenis">Jenis</label>
            <select id="fjenis" name="jenis" class="form-control">
                <option value="">Semua Jenis</option>
                <?php foreach ($allowedJenis as $j): ?>
                    <option value="<?= e($j) ?>" <?= $filterJenis === $j ? 'selected' : '' ?>>
                        <?= e(strtoupper(str_replace('_', ' ', $j))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="foutlet">Outlet</label>
            <select id="foutlet" name="outlet_id" class="form-control">
                <option value="0">Semua Outlet</option>
                <?php foreach ($allOutlets as $o): ?>
                    <option value="<?= (int)$o['id'] ?>" <?= $filterOutlet === (int)$o['id'] ? 'selected' : '' ?>>
                        <?= e((string)$o['nama_outlet']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="justify-content: flex-end;">
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-outline btn-sm">Filter</button>
                <a href="paket.php" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Paket</th>
                    <th>Jenis</th>
                    <th>Outlet</th>
                    <th>Harga</th>
                    <th>Estimasi</th>
                    <th>Status</th>
                    <?php if ($canManage): ?><th>Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($packages)): ?>
                    <tr><td colspan="<?= $canManage ? 7 : 6 ?>">Belum ada data paket layanan.</td></tr>
                <?php endif; ?>
                <?php foreach ($packages as $p): ?>
                    <tr>
                        <td><strong><?= e((string)$p['nama_paket']) ?></strong></td>
                        <td><?= e(strtoupper(str_replace('_', ' ', (string)$p['jenis']))) ?></td>
                        <td><?= e((string)$p['nama_outlet']) ?></td>
                        <td><strong><?= rupiah((int)$p['harga']) ?></strong> / <?= e((string)$p['satuan']) ?></td>
                        <td><?= (int)$p['estimasi_hari'] ?> hari</td>
                        <td>
                            <?php if ((int)$p['is_active'] === 1): ?>
                                <span class="badge badge-diambil">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-belum_dibayar">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($canManage): ?>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="paket.php?edit=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" action="paket.php" onsubmit="return confirm('Hapus paket ini?');" style="display: inline;">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn-pink btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div style="margin-top: 14px; display: flex; gap: 6px; flex-wrap: wrap;">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a
                    href="paket.php?page=<?= $p ?>&amp;q=<?= urlencode($search) ?>&amp;jenis=<?= urlencode($filterJenis) ?>&amp;outlet_id=<?= $filterOutlet ?>"
                    class="btn btn-sm <?= $p === $page ? 'btn-blue' : 'btn-outline' ?>"
                ><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>