<?php
declare(strict_types=1);

$pageTitle = 'Pengguna Akun';
$pageSubtitle = 'Kelola akun petugas (Super Admin, Admin, Kasir, Owner) dan penempatan outlet';

require_once __DIR__ . '/includes/layout_top.php';
require_role(['super_admin', 'admin']);

$errors = [];
$editUser = null;
$allowedRoles = ['super_admin', 'admin', 'kasir', 'owner'];

$outletsStmt = $pdo->query('SELECT id, nama_outlet FROM outlets ORDER BY nama_outlet ASC');
$allOutlets = $outletsStmt->fetchAll();

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmtE = $pdo->prepare('SELECT id, outlet_id, nama_lengkap, username, role, is_active FROM users WHERE id = :id LIMIT 1');
        $stmtE->execute(['id' => $editId]);
        $rowE = $stmtE->fetch();
        if ($rowE !== false) {
            $editUser = $rowE;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('pengguna.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $outletId = (int)($_POST['outlet_id'] ?? 0);
        $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role = (string)($_POST['role'] ?? 'kasir');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($outletId <= 0) {
            $errors[] = 'Outlet wajib dipilih.';
        }
        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }
        if ($username === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
            $errors[] = 'Username wajib diisi (3-60 karakter, huruf/angka/underscore/titik/strip).';
        }
        if (!in_array($role, $allowedRoles, true)) {
            $errors[] = 'Role pengguna tidak valid.';
        }
        if ($id === 0 && strlen($password) < 8) {
            $errors[] = 'Password wajib diisi minimal 8 karakter untuk akun baru.';
        }
        if ($id > 0 && $password !== '' && strlen($password) < 8) {
            $errors[] = 'Password baru minimal 8 karakter jika ingin diubah.';
        }

        if (empty($errors)) {
            try {
                if ($id > 0) {
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare('
                            UPDATE users
                            SET outlet_id = :outlet_id,
                                nama_lengkap = :nama,
                                username = :username,
                                password_hash = :hash,
                                role = :role,
                                is_active = :active
                            WHERE id = :id
                        ');
                        $stmt->execute([
                            'outlet_id' => $outletId,
                            'nama'      => $namaLengkap,
                            'username'  => $username,
                            'hash'      => $hash,
                            'role'      => $role,
                            'active'    => $isActive,
                            'id'        => $id,
                        ]);
                    } else {
                        $stmt = $pdo->prepare('
                            UPDATE users
                            SET outlet_id = :outlet_id,
                                nama_lengkap = :nama,
                                username = :username,
                                role = :role,
                                is_active = :active
                            WHERE id = :id
                        ');
                        $stmt->execute([
                            'outlet_id' => $outletId,
                            'nama'      => $namaLengkap,
                            'username'  => $username,
                            'role'      => $role,
                            'active'    => $isActive,
                            'id'        => $id,
                        ]);
                    }
                    set_flash('success', 'Data akun pengguna berhasil diperbarui.');
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('
                        INSERT INTO users (outlet_id, nama_lengkap, username, password_hash, role, is_active)
                        VALUES (:outlet_id, :nama, :username, :hash, :role, :active)
                    ');
                    $stmt->execute([
                        'outlet_id' => $outletId,
                        'nama'      => $namaLengkap,
                        'username'  => $username,
                        'hash'      => $hash,
                        'role'      => $role,
                        'active'    => $isActive,
                    ]);
                    set_flash('success', 'Akun pengguna baru berhasil dibuat.');
                }
                redirect('pengguna.php');
            } catch (PDOException $e) {
                if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                    $errors[] = 'Username sudah digunakan oleh pengguna lain.';
                } else {
                    error_log('User save error: ' . $e->getMessage());
                    $errors[] = 'Gagal menyimpan data pengguna.';
                }
            }
        }

        if (!empty($errors)) {
            $editUser = [
                'id'           => $id,
                'outlet_id'    => $outletId,
                'nama_lengkap' => $namaLengkap,
                'username'     => $username,
                'role'         => $role,
                'is_active'    => $isActive,
            ];
        }
    } elseif ($action === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId === (int)$authUser['id']) {
            set_flash('error', 'Anda tidak dapat menghapus akun sendiri yang sedang login.');
            redirect('pengguna.php');
        }
        if ($delId > 0) {
            try {
                $stmtDel = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $stmtDel->execute(['id' => $delId]);
                set_flash('success', 'Akun pengguna berhasil dihapus.');
            } catch (PDOException $e) {
                set_flash('error', 'Akun tidak dapat dihapus karena sudah tercatat pada transaksi/riwayat.');
            }
        }
        redirect('pengguna.php');
    }
}

$usersList = $pdo->query('
    SELECT u.id, u.nama_lengkap, u.username, u.role, u.is_active, u.last_login_at, o.nama_outlet
    FROM users u
    INNER JOIN outlets o ON o.id = u.outlet_id
    ORDER BY u.id ASC
')->fetchAll();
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
        <h2 class="card-title"><?= $editUser ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna Baru' ?></h2>
        <?php if ($editUser): ?>
            <a href="pengguna.php" class="btn btn-outline btn-sm">Batal Edit</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="pengguna.php">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editUser['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    class="form-control"
                    value="<?= e((string)($editUser['nama_lengkap'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    value="<?= e((string)($editUser['username'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">
                    Password <?= $editUser ? '(Kosongkan jika tidak diubah)' : '(Min. 8 karakter)' ?>
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    <?= $editUser ? '' : 'required' ?>
                >
            </div>

            <div class="form-group">
                <label for="outlet_id">Outlet</label>
                <select id="outlet_id" name="outlet_id" class="form-control" required>
                    <?php $selOutlet = (int)($editUser['outlet_id'] ?? $authUser['outlet_id']); ?>
                    <?php foreach ($allOutlets as $o): ?>
                        <option value="<?= (int)$o['id'] ?>" <?= (int)$o['id'] === $selOutlet ? 'selected' : '' ?>>
                            <?= e((string)$o['nama_outlet']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="role">Role Hak Akses</label>
                <select id="role" name="role" class="form-control" required>
                    <?php $selRole = (string)($editUser['role'] ?? 'kasir'); ?>
                    <?php foreach ($allowedRoles as $r): ?>
                        <option value="<?= e($r) ?>" <?= $selRole === $r ? 'selected' : '' ?>>
                            <?= e(strtoupper(str_replace('_', ' ', $r))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="margin-top: 12px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    <?= (!isset($editUser['is_active']) || (int)$editUser['is_active'] === 1) ? 'checked' : '' ?>
                >
                Akun Aktif
            </label>

            <button type="submit" class="btn btn-pink">
                <?= $editUser ? 'Simpan Perubahan Akun' : 'Simpan Akun Pengguna' ?>
            </button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Akun Pengguna (<?= count($usersList) ?>)</h2>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Outlet</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usersList as $u): ?>
                    <tr>
                        <td><strong><?= e((string)$u['nama_lengkap']) ?></strong></td>
                        <td><?= e((string)$u['username']) ?></td>
                        <td><?= e((string)$u['nama_outlet']) ?></td>
                        <td><span class="badge badge-baru"><?= e(strtoupper(str_replace('_', ' ', (string)$u['role']))) ?></span></td>
                        <td>
                            <?php if ((int)$u['is_active'] === 1): ?>
                                <span class="badge badge-diambil">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-belum_dibayar">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_tanggal($u['last_login_at'])) ?></td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="pengguna.php?edit=<?= (int)$u['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <?php if ((int)$u['id'] !== (int)$authUser['id']): ?>
                                    <form method="POST" action="pengguna.php" onsubmit="return confirm('Hapus akun ini?');" style="display: inline;">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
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
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>