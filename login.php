<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/config/database.php';

start_secure_session();

if (is_logged_in()) {
    redirect('index.php');
}

$errorMessage = '';
$flash = get_flash();$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $usernameInput = trim((string)($_POST['username'] ?? ''));
        $passwordInput = (string)($_POST['password'] ?? '');

        if ($usernameInput === '' || $passwordInput === '') {$errorMessage = 'Username dan password wajib diisi.';
        } else {
            $stmt =$pdo->prepare('
                SELECT
                    u.id,
                    u.outlet_id,
                    u.nama_lengkap,
                    u.username,
                    u.password_hash,
                    u.role,
                    u.is_active,
                    o.kode_outlet,
                    o.nama_outlet
                FROM users u
                INNER JOIN outlets o ON o.id = u.outlet_id
                WHERE u.username = :username
                LIMIT 1
            ');
            $stmt->execute(['username' =>$usernameInput]);
            $userRow =$stmt->fetch();

            if (
                $userRow !== false
                && (int)$userRow['is_active'] === 1
                && password_verify($passwordInput, (string)$userRow['password_hash'])
            ) {
                if (password_needs_rehash((string)$userRow['password_hash'], PASSWORD_DEFAULT)) {$newHash = password_hash($passwordInput, PASSWORD_DEFAULT);$rehashStmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');$rehashStmt->execute([
                        'hash' => $newHash,
                        'id'   => (int)$userRow['id'],
                    ]);
                }

                $updateLogin =$pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
                $updateLogin->execute(['id' => (int)$userRow['id']]);

                session_regenerate_id(true);
                $_SESSION['auth_user'] = [
                    'id'           => (int)$userRow['id'],
                    'outlet_id'    => (int)$userRow['outlet_id'],
                    'kode_outlet'  => (string)$userRow['kode_outlet'],
                    'nama_outlet'  => (string)$userRow['nama_outlet'],
                    'nama_lengkap' => (string)$userRow['nama_lengkap'],
                    'username'     => (string)$userRow['username'],
                    'role'         => (string)$userRow['role'],
                ];

                set_flash('success', 'Selamat datang kembali, ' . (string)$userRow['nama_lengkap'] . '.');
                redirect('index.php');
            } else {
                $errorMessage = 'Username atau password salah, atau akun sedang nonaktif.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Laundry Management</title>
    <link rel="stylesheet" href="assets/app.css">
    <style>
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(135deg, var(--blue-50) 0%, var(--orange-50) 52%, var(--pink-50) 100%);
        }
        .login-box {
            width: 100%;
            max-width: 420px;
            background: var(--bg-card);
            border: 1px solid var(--line-soft);
            border-radius: var(--radius-lg);
            padding: 28px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
        }
        .login-brand {
            font-size: 20px;
            font-weight: 800;
            color: var(--blue-700);
            margin-bottom: 4px;
        }
        .login-sub {
            font-size: 13px;
            color: var(--ink-muted);
            margin-bottom: 20px;
        }
        .login-footer-links {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--line-soft);
            display: flex;
            justify-content: space-between;
            font-size: 12.5px;
        }
    </style>
</head>
<body class="login-page">
    <div class="login-box">
        <div class="login-brand">Laundry Management</div>
        <div class="login-sub">Masuk ke sistem pendataan &amp; transaksi laundry UMKM</div>

        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e((string)($flash['type'] ?? 'warning')) ?>">
                <?= e((string)($flash['message'] ?? '')) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-error"><?= e($errorMessage) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="off">
            <?= csrf_input() ?>

            <div class="form-group" style="margin-bottom: 14px;">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    value="<?= e($usernameInput) ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-group" style="margin-bottom: 18px;">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                >
            </div>

            <button type="submit" class="btn btn-blue" style="width: 100%; padding: 10px 16px;">
                Masuk ke Sistem
            </button>
        </form>

        <div class="login-footer-links">
            <a href="cek_status.php">Cek Status Cucian Pelanggan</a>
            <span style="color: var(--ink-muted);">Role: Admin / Kasir / Owner</span>
        </div>
    </div>
</body>
</html>