<?php
declare(strict_types=1);

$pageTitle = 'Data Outlet';
$pageSubtitle = 'Kelola cabang/outlet laundry beserta informasi kontak dan alamat';

require_once __DIR__ . '/includes/layout_top.php';
require_role(['super_admin', 'admin']);

$errors = [];
$editOutlet = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmtEdit = $pdo->prepare('SELECT * FROM outlets WHERE id = :id LIMIT 1');
        $stmtEdit->execute(['id' => $editId]);
        $rowEdit = $stmtEdit->fetch();
        if ($rowEdit !== false) {
            $editOutlet = $rowEdit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('outlet.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $kodeOutlet = strtoupper(trim((string)($_POST['kode_outlet'] ?? '')));
        $namaOutlet = trim((string)($_POST['nama_outlet'] ?? ''));
        $telepon = trim((string)($_POST['telepon'] ?? ''));
        $alamat = trim((string)($_POST['alamat'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($kodeOutlet === '' || strlen($kodeOutlet) > 20) {
            $errors[] = 'Kode outlet wajib diisi (maksimal 20 karakter).';
        }
        if ($namaOutlet === '') {
            $errors[] = 'Nama outlet wajib diisi.';
        }
        if ($telepon === '') {
            $errors[] = 'Nomor telepon outlet wajib diisi.';
        }
        if ($alamat === '') {
            $errors[] = 'Alamat outlet wajib diisi.';
        }

        if (empty($errors)) {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare('
                        UPDATE outlets
                        SET kode_outlet = :kode,
                            nama_outlet = :nama,
                            telepon = :telepon,
                            alamat = :alamat,
                            is_active = :active
                        WHERE id = :id
                    ');
                    $stmt->execute([
                        'kode'    => $kodeOutlet,
                        'nama'    => $namaOutlet,
                        'telepon' => $telepon,
                        'alamat'  => $alamat,
                        'active'  => $isActive,
                        'id'      => $id,
                    ]);
                    set_flash('success', 'Data outlet berhasil diperbarui.');
                } else {
                    $stmt = $pdo->prepare('
                        INSERT INTO outlets (kode_outlet, nama_outlet, telepon, alamat, is_active)
                        VALUES (:kode, :nama, :telepon, :alamat, :active)
                    ');
                    $stmt->execute([
                        'kode'    => $kodeOutlet,
                        'nama'    => $namaOutlet,
                        'telepon' => $telepon,
                        'alamat'  => $alamat,
                        'active'  => $isActive,
                    ]);
                    set_flash('success', 'Outlet baru berhasil ditambahkan.');
                }
                redirect('outlet.php');
            } catch (PDOException $e) {
                if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                    $errors[] = 'Kode outlet sudah digunakan. Gunakan kode outlet yang unik.';
                } else {
                    error_log('Outlet save error: ' . $e->getMessage());
                    $errors[] = 'Gagal menyimpan data outlet.';
                }
            }
        }

        if (!empty($errors)) {
            $editOutlet = [
                'id'          => $id,
                'kode_outlet' => $kodeOutlet,
                'nama_outlet' => $namaOutlet,
                'telepon'     => $telepon,
                'alamat'      => $alamat,
                'is_active'   => $isActive,
            ];
        }
    } elseif ($action === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            try {
                $stmtDel = $pdo->prepare('DELETE FROM outlets WHERE id = :id');
                $stmtDel->execute(['id' => $delId]);
                set_flash('success', 'Data outlet berhasil dihapus.');
            } catch (PDOException $e) {
                set_flash('error', 'Outlet tidak dapat dihapus karena sudah dipakai pada data user, paket, atau transaksi.');
            }
        }
        redirect('outlet.php');
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$perPage = 8;
$page = max(1, (int)($_GET['page'] ?? 1));

$whereSql = ' WHERE 1=1 ';
$params = [];
if ($search !== '') {
    $whereSql .= ' AND (kode_outlet LIKE :q1 OR nama_outlet LIKE :q2 OR alamat LIKE :q3) ';
    $like = '%' . $search . '%';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
}

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM outlets' . $whereSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare('
    SELECT *
    FROM outlets
    ' . $whereSql . '
    ORDER BY id ASC
    LIMIT :limit OFFSET :offset
');
foreach ($params as $k => $v) {
    $listStmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$outlets = $listStmt->fetchAll();
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?= $editOutlet ? 'Edit Data Outlet' : 'Tambah Outlet Baru' ?></h2>
        <?php if ($editOutlet): ?>
            <a href="outlet.php" class="btn btn-outline btn-sm">Batal Edit</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="outlet.php">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editOutlet['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="kode_outlet">Kode Outlet</label>
                <input
                    type="text"
                    id="kode_outlet"
                    name="kode_outlet"
                    class="form-control"
                    placeholder="Contoh: OUT-DPS"
                    value="<?= e((string)($editOutlet['kode_outlet'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="nama_outlet">Nama Outlet</label>
                <input
                    type="text"
                    id="nama_outlet"
                    name="nama_outlet"
                    class="form-control"
                    placeholder="Contoh: Cabang Denpasar"
                    value="<?= e((string)($editOutlet['nama_outlet'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="telepon">No. Telepon</label>
                <input
                    type="text"
                    id="telepon"
                    name="telepon"
                    class="form-control"
                    placeholder="0812xxxxxxxx"
                    value="<?= e((string)($editOutlet['telepon'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="alamat">Alamat Lengkap</label>
                <input
                    type="text"
                    id="alamat"
                    name="alamat"
                    class="form-control"
                    placeholder="Jl. ..."
                    value="<?= e((string)($editOutlet['alamat'] ?? '')) ?>"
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
                    <?= (!isset($editOutlet['is_active']) || (int)$editOutlet['is_active'] === 1) ? 'checked' : '' ?>
                >
                Outlet Aktif Beroperasi
            </label>

            <button type="submit" class="btn btn-blue">
                <?= $editOutlet ? 'Simpan Perubahan' : 'Simpan Outlet' ?>
            </button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Outlet (<?= $totalRows ?>)</h2>
        <form method="GET" action="outlet.php" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input
                type="text"
                name="q"
                class="form-control"
                style="width: 220px;"
                placeholder="Cari kode / nama / alamat..."
                value="<?= e($search) ?>"
            >
            <button type="submit" class="btn btn-outline btn-sm">Cari</button>
            <?php if ($search !== ''): ?>
                <a href="outlet.php" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Outlet</th>
                    <th>Telepon</th>
                    <th>Alamat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($outlets)): ?>
                    <tr><td colspan="6">Belum ada data outlet.</td></tr>
                <?php endif; ?>
                <?php foreach ($outlets as $o): ?>
                    <tr>
                        <td><strong><?= e((string)$o['kode_outlet']) ?></strong></td>
                        <td><?= e((string)$o['nama_outlet']) ?></td>
                        <td><?= e((string)$o['telepon']) ?></td>
                        <td><?= e((string)$o['alamat']) ?></td>
                        <td>
                            <?php if ((int)$o['is_active'] === 1): ?>
                                <span class="badge badge-diambil">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-belum_dibayar">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="outlet.php?edit=<?= (int)$o['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" action="outlet.php" onsubmit="return confirm('Hapus outlet ini?');" style="display: inline;">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                                    <button type="submit" class="btn btn-pink btn-sm">Hapus</button>
                                </form>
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
                    href="outlet.php?page=<?= $p ?>&amp;q=<?= urlencode($search) ?>"
                    class="btn btn-sm <?= $p === $page ? 'btn-blue' : 'btn-outline' ?>"
                ><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>