<?php
declare(strict_types=1);

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}

if (!function_exists('set_flash')) {
    function set_flash(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION['_flash'][$type][] = $message;
    }
}

if (!function_exists('get_flash')) {
    function get_flash(?string $type = null): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return [];
        }

        if ($type !== null) {
            $msgs = $_SESSION['_flash'][$type] ?? [];
            unset($_SESSION['_flash'][$type]);
            return is_array($msgs) ? $msgs : [];
        }

        $all = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $all;
    }
}

if (!function_exists('rupiah')) {
    function rupiah(int|float $amount): string
    {
        return 'Rp ' . number_format((float)$amount, 0, ',', '.');
    }
}

if (!function_exists('format_qty')) {
    function format_qty(float $qty): string
    {
        if (floor($qty) === $qty) {
            return (string)(int)$qty;
        }
        return rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
    }
}

if (!function_exists('format_tanggal')) {
    function format_tanggal(?string $datetime, string $format = 'd-m-Y H:i'): string
    {
        if ($datetime === null || $datetime === '' || str_starts_with($datetime, '0000-00-00')) {
            return '-';
        }
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        return date($format, $ts);
    }
}

/**
 * Menghitung progres loyalitas 10x transaksi selesai/diambil untuk klaim
 * gratis 1x siklus Cuci Koin (maks 8 kg) + 1x siklus Kering Koin (maks 8 kg).
 */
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