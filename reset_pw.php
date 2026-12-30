<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

$newHash = password_hash('Password123!', PASSWORD_BCRYPT);
$stmt = $pdo->prepare('UPDATE users SET password_hash = :hash, is_active = 1');
$stmt->execute(['hash' => $newHash]);

echo "Berhasil update password semua akun menjadi: <strong>Password123!</strong><br>";
echo "Segera hapus file <code>reset_pw.php</code> setelah selesai login.";