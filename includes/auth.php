<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['auth_user']) && is_array($_SESSION['auth_user']);
}

function current_user(): ?array
{
    start_secure_session();
    return $_SESSION['auth_user'] ?? null;
}

function require_login(): array
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses sistem.');
        redirect('login.php');
    }
    return (array)$_SESSION['auth_user'];
}

function require_role(array $allowedRoles): array
{
    $user = require_login();
    $role = (string)($user['role'] ?? '');
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        set_flash('error', 'Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
        redirect('index.php');
    }
    return $user;
}

function can_manage_master(array $user): bool
{
    return in_array((string)($user['role'] ?? ''), ['super_admin', 'admin'], true);
}

function can_operate_transaction(array $user): bool
{
    return in_array((string)($user['role'] ?? ''), ['super_admin', 'admin', 'kasir'], true);
}