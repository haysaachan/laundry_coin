<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

require_login();

$format = strtolower(trim((string)($_GET['format'] ?? 'csv')));
if (!in_array($format, ['csv', 'xls'], true)) {
    $format = 'csv';
}

$tglMulai = trim((string)($_GET['tgl_mulai'] ?? date('Y-m-01')));
$tglSelesai = trim((string)($_GET['tgl_selesai'] ?? date('Y-m-d')));
$filterOutlet = (int)($_GET['outlet_id'] ?? 0);
$filterStatusCucian = (string)($_GET['status_cucian'] ?? '');
$filterStatusBayar = (string)($_GET['status_bayar'] ?? '');

if (DateTime::createFromFormat('Y-m-d', $tglMulai) === false) {
    $tglMulai = date('Y-m-01');
}
if (DateTime::createFromFormat('Y-m-d', $tglSelesai) === false) {
    $tglSelesai = date('Y-m-d');
}
if ($tglMulai > $tglSelesai) {
    [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
}

$allowedStatusCucian = ['baru', 'proses', 'selesai', 'diambil'];
$allowedStatusBayar = ['belum_dibayar', 'sebagian', 'dibayar'];

$whereSql = ' WHERE DATE(t.tgl_masuk) BETWEEN :tgl_mulai AND :tgl_selesai ';
$params = [
    'tgl_mulai'   => $tglMulai,
    'tgl_selesai' => $tglSelesai,
];

if ($filterOutlet > 0) {
    $whereSql .= ' AND t.outlet_id = :outlet_id ';
    $params['outlet_id'] = $filterOutlet;
}
if (in_array($filterStatusCucian, $allowedStatusCucian, true)) {
    $whereSql .= ' AND t.status_cucian = :status_cucian ';
    $params['status_cucian'] = $filterStatusCucian;
}
if (in_array($filterStatusBayar, $allowedStatusBayar, true)) {
    $whereSql .= ' AND t.status_bayar = :status_bayar ';
    $params['status_bayar'] = $filterStatusBayar;
}

$stmt = $pdo->prepare('
    SELECT
        t.kode_invoice,
        t.tgl_masuk,
        t.batas_waktu,
        o.nama_outlet,
        c.nama AS nama_pelanggan,
        c.telepon AS telp_pelanggan,
        u.nama_lengkap AS nama_petugas,
        COALESCE(SUM(ti.qty), 0) AS total_qty,
        t.subtotal,
        t.diskon_rupiah,
        t.biaya_tambahan,
        t.total_bayar,
        t.jumlah_dibayar,
        GREATEST(0, CAST(t.total_bayar AS SIGNED) - CAST(t.jumlah_dibayar AS SIGNED)) AS sisa_tagihan,
        t.status_cucian,
        t.status_bayar
    FROM transactions t
    INNER JOIN outlets o ON o.id = t.outlet_id
    INNER JOIN customers c ON c.id = t.customer_id
    INNER JOIN users u ON u.id = t.user_id
    LEFT JOIN transaction_items ti ON ti.transaction_id = t.id
    ' . $whereSql . '
    GROUP BY t.id
    ORDER BY t.id DESC
');
$stmt->execute($params);
$rows = $stmt->fetchAll();

$headers = [
    'Kode Invoice',
    'Tanggal Masuk',
    'Batas Pengambilan',
    'Outlet',
    'Pelanggan',
    'Telepon',
    'Petugas',
    'Total Qty',
    'Subtotal',
    'Diskon (Rp)',
    'Biaya Tambahan',
    'Total Bayar',
    'Jumlah Dibayar',
    'Sisa Tagihan',
    'Status Cucian',
    'Status Bayar',
];

$filenameBase = sprintf('laporan_laundry_%s_sd_%s', $tglMulai, $tglSelesai);

if ($format === 'xls') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filenameBase . '.xls"');
    echo "\xEF\xBB\xBF";
    echo '<table border="1"><thead><tr>';
    foreach ($headers as $h) {
        echo '<th>' . e($h) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        echo '<td>' . e((string)$r['kode_invoice']) . '</td>';
        echo '<td>' . e((string)$r['tgl_masuk']) . '</td>';
        echo '<td>' . e((string)$r['batas_waktu']) . '</td>';
        echo '<td>' . e((string)$r['nama_outlet']) . '</td>';
        echo '<td>' . e((string)$r['nama_pelanggan']) . '</td>';
        echo '<td>' . e((string)$r['telp_pelanggan']) . '</td>';
        echo '<td>' . e((string)$r['nama_petugas']) . '</td>';
        echo '<td>' . e((string)$r['total_qty']) . '</td>';
        echo '<td>' . (int)$r['subtotal'] . '</td>';
        echo '<td>' . (int)$r['diskon_rupiah'] . '</td>';
        echo '<td>' . (int)$r['biaya_tambahan'] . '</td>';
        echo '<td>' . (int)$r['total_bayar'] . '</td>';
        echo '<td>' . (int)$r['jumlah_dibayar'] . '</td>';
        echo '<td>' . (int)$r['sisa_tagihan'] . '</td>';
        echo '<td>' . e((string)$r['status_cucian']) . '</td>';
        echo '<td>' . e((string)$r['status_bayar']) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filenameBase . '.csv"');
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
if ($out !== false) {
    fputcsv($out, $headers);
    foreach ($rows as $r) {
        fputcsv($out, [
            (string)$r['kode_invoice'],
            (string)$r['tgl_masuk'],
            (string)$r['batas_waktu'],
            (string)$r['nama_outlet'],
            (string)$r['nama_pelanggan'],
            (string)$r['telp_pelanggan'],
            (string)$r['nama_petugas'],
            (string)$r['total_qty'],
            (int)$r['subtotal'],
            (int)$r['diskon_rupiah'],
            (int)$r['biaya_tambahan'],
            (int)$r['total_bayar'],
            (int)$r['jumlah_dibayar'],
            (int)$r['sisa_tagihan'],
            (string)$r['status_cucian'],
            (string)$r['status_bayar'],
        ]);
    }
    fclose($out);
}
exit;