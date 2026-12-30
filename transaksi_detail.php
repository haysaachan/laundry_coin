<?php
declare(strict_types=1);

$pageTitle = 'Detail Transaksi & Struk';
$pageSubtitle = 'Kelola status cucian, siklus mesin koin, pembayaran/pelunasan, notifikasi WA, dan cetak invoice';

require_once __DIR__ . '/includes/layout_top.php';
if (file_exists(__DIR__ . '/includes/wa_notifier.php')) {
    require_once __DIR__ . '/includes/wa_notifier.php';
}

$trxId = (int)($_GET['id'] ?? 0);
if ($trxId <= 0) {
    redirect('transaksi.php');
}

$canOperate = can_operate_transaction($authUser);
$allowedStatusCucian = ['baru', 'proses', 'selesai', 'diambil'];
$allowedMetode = ['tunai', 'qris', 'transfer'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('transaksi_detail.php?id=' . $trxId);
    }

    if (!$canOperate) {
        set_flash('error', 'Role Anda hanya memiliki akses melihat data transaksi.');
        redirect('transaksi_detail.php?id=' . $trxId);
    }

    $aksi = (string)($_POST['aksi'] ?? '');

    if ($aksi === 'update_status') {
        $statusBaru = (string)($_POST['status_cucian'] ?? '');
        $catatanLog = trim((string)($_POST['catatan_log'] ?? ''));

        if (!in_array($statusBaru, $allowedStatusCucian, true)) {
            $errors[] = 'Status cucian tidak valid.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmtCur = $pdo->prepare('SELECT status_cucian, machine_id FROM transactions WHERE id = :id FOR UPDATE');
                $stmtCur->execute(['id' => $trxId]);
                $cur = $stmtCur->fetch(PDO::FETCH_ASSOC);

                if ($cur === false) {
                    throw new RuntimeException('Transaksi tidak ditemukan.');
                }

                $statusLama = (string)$cur['status_cucian'];
                $machineId  = $cur['machine_id'] !== null ? (int)$cur['machine_id'] : null;

                $tglDiambilSql = $statusBaru === 'diambil' ? 'COALESCE(tgl_diambil, NOW())' : 'tgl_diambil';
                $stmtUpd = $pdo->prepare("
                    UPDATE transactions
                    SET status_cucian = :status_baru,
                        tgl_diambil = {$tglDiambilSql}
                    WHERE id = :id
                ");
                $stmtUpd->execute([
                    'status_baru' => $statusBaru,
                    'id'          => $trxId,
                ]);

                $stmtLog = $pdo->prepare('
                    INSERT INTO transaction_status_logs (
                        transaction_id, user_id, status_lama, status_baru, catatan_log
                    ) VALUES (
                        :transaction_id, :user_id, :status_lama, :status_baru, :catatan_log
                    )
                ');
                $stmtLog->execute([
                    'transaction_id' => $trxId,
                    'user_id'        => (int)$authUser['id'],
                    'status_lama'    => $statusLama,
                    'status_baru'    => $statusBaru,
                    'catatan_log'    => $catatanLog !== '' ? $catatanLog : ('Status diubah menjadi ' . $statusBaru),
                ]);

                if ($machineId !== null) {
                    $statusMesin = in_array($statusBaru, ['selesai', 'diambil'], true) ? 'tersedia' : 'dipakai';
                    $stmtMach = $pdo->prepare('UPDATE machines SET status_mesin = :status_mesin WHERE id = :id');
                    $stmtMach->execute([
                        'status_mesin' => $statusMesin,
                        'id'           => $machineId,
                    ]);
                }

                $pdo->commit();

                if ($statusBaru === 'selesai' && $statusLama !== 'selesai' && function_exists('prepare_or_send_coin_laundry_wa')) {
                    $waRes = prepare_or_send_coin_laundry_wa($pdo, $trxId, false);
                    set_flash(
                        $waRes['ok'] ? 'success' : 'warning',
                        'Status cucian berhasil diperbarui menjadi SELESAI. ' . $waRes['message']
                    );
                } else {
                    set_flash('success', 'Status cucian berhasil diperbarui menjadi ' . strtoupper($statusBaru) . '.');
                }
                redirect('transaksi_detail.php?id=' . $trxId);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memperbarui status cucian.';
            }
        }
    } elseif ($aksi === 'tambah_pembayaran') {
        $metodeBayar = (string)($_POST['metode_bayar'] ?? 'tunai');
        if (!in_array($metodeBayar, $allowedMetode, true)) {
            $metodeBayar = 'tunai';
        }
        $uangDiterima = (int)($_POST['uang_diterima'] ?? 0);
        $keteranganBayar = trim((string)($_POST['keterangan_bayar'] ?? ''));

        if ($uangDiterima <= 0) {
            $errors[] = 'Nominal uang diterima harus lebih dari Rp 0.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmtTrxLock = $pdo->prepare('
                    SELECT total_bayar, jumlah_dibayar
                    FROM transactions
                    WHERE id = :id
                    FOR UPDATE
                ');
                $stmtTrxLock->execute(['id' => $trxId]);
                $trxLock = $stmtTrxLock->fetch(PDO::FETCH_ASSOC);

                if ($trxLock === false) {
                    throw new RuntimeException('Transaksi tidak ditemukan.');
                }

                $totalBayar = (int)$trxLock['total_bayar'];
                $sudahBayar = (int)$trxLock['jumlah_dibayar'];
                $sisaTagihan = max(0, $totalBayar - $sudahBayar);

                if ($sisaTagihan <= 0) {
                    throw new RuntimeException('Transaksi ini sudah lunas.');
                }

                $nominalMasuk = min($sisaTagihan, $uangDiterima);
                $kembalian = max(0, $uangDiterima - $sisaTagihan);
                $dibayarBaru = $sudahBayar + $nominalMasuk;
                $lunasSekarang = $dibayarBaru >= $totalBayar;
                $statusBayarBaru = $lunasSekarang ? 'dibayar' : 'sebagian';

                $stmtUpdBayar = $pdo->prepare('
                    UPDATE transactions
                    SET jumlah_dibayar = :jumlah_dibayar,
                        kembalian = :kembalian,
                        status_bayar = :status_bayar,
                        tgl_bayar = CASE WHEN :is_lunas = 1 THEN NOW() ELSE tgl_bayar END
                    WHERE id = :id
                ');
                $stmtUpdBayar->execute([
                    'jumlah_dibayar' => $dibayarBaru,
                    'kembalian'      => $kembalian,
                    'status_bayar'   => $statusBayarBaru,
                    'is_lunas'       => $lunasSekarang ? 1 : 0,
                    'id'             => $trxId,
                ]);

                $stmtInsPay = $pdo->prepare('
                    INSERT INTO transaction_payments (
                        transaction_id, user_id, metode_bayar, nominal_bayar, uang_diterima, kembalian, keterangan, paid_at
                    ) VALUES (
                        :transaction_id, :user_id, :metode_bayar, :nominal_bayar, :uang_diterima, :kembalian, :keterangan, NOW()
                    )
                ');
                $stmtInsPay->execute([
                    'transaction_id' => $trxId,
                    'user_id'        => (int)$authUser['id'],
                    'metode_bayar'   => $metodeBayar,
                    'nominal_bayar'  => $nominalMasuk,
                    'uang_diterima'  => $uangDiterima,
                    'kembalian'      => $kembalian,
                    'keterangan'     => $keteranganBayar !== '' ? $keteranganBayar : ($lunasSekarang ? 'Pelunasan tagihan' : 'Pembayaran cicilan/DP'),
                ]);

                $pdo->commit();
                set_flash('success', 'Pembayaran sebesar ' . rupiah($nominalMasuk) . ' berhasil dicatat.');
                redirect('transaksi_detail.php?id=' . $trxId);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e instanceof RuntimeException) {
                    $errors[] = $e->getMessage();
                } else {
                    $errors[] = 'Gagal mencatat pembayaran.';
                }
            }
        }
    } elseif ($aksi === 'kirim_ulang_wa' && function_exists('prepare_or_send_coin_laundry_wa')) {
        $waRes = prepare_or_send_coin_laundry_wa($pdo, $trxId, false);
        set_flash($waRes['ok'] ? 'success' : 'warning', $waRes['message']);
        redirect('transaksi_detail.php?id=' . $trxId);
    } elseif ($aksi === 'tandai_wa_terkirim' && function_exists('prepare_or_send_coin_laundry_wa')) {
        $waRes = prepare_or_send_coin_laundry_wa($pdo, $trxId, true);
        set_flash($waRes['ok'] ? 'success' : 'error', $waRes['message']);
        redirect('transaksi_detail.php?id=' . $trxId);
    }
}

$stmtTrx = $pdo->prepare('
    SELECT
        t.*,
        c.kode_pelanggan,
        c.nama AS nama_pelanggan,
        c.telepon AS telp_pelanggan,
        c.alamat AS alamat_pelanggan,
        o.kode_outlet,
        o.nama_outlet,
        o.alamat AS alamat_outlet,
        o.telepon AS telp_outlet,
        u.nama_lengkap AS nama_petugas,
        m.kode_mesin,
        m.nama_mesin,
        m.tipe_mesin,
        m.kapasitas_kg
    FROM transactions t
    INNER JOIN customers c ON c.id = t.customer_id
    INNER JOIN outlets o ON o.id = t.outlet_id
    INNER JOIN users u ON u.id = t.user_id
    LEFT JOIN machines m ON m.id = t.machine_id
    WHERE t.id = :id
    LIMIT 1
');
$stmtTrx->execute(['id' => $trxId]);
$trx = $stmtTrx->fetch(PDO::FETCH_ASSOC);

if ($trx === false) {
    set_flash('error', 'Data transaksi tidak ditemukan.');
    redirect('transaksi.php');
}

$stmtItems = $pdo->prepare('
    SELECT
        ti.*,
        p.nama_paket,
        p.satuan,
        p.jenis,
        p.max_kg,
        p.durasi_menit
    FROM transaction_items ti
    INNER JOIN packages p ON p.id = ti.package_id
    WHERE ti.transaction_id = :tid
    ORDER BY ti.id ASC
');
$stmtItems->execute(['tid' => $trxId]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

$stmtLogs = $pdo->prepare('
    SELECT
        l.*,
        u.nama_lengkap AS nama_user
    FROM transaction_status_logs l
    LEFT JOIN users u ON u.id = l.user_id
    WHERE l.transaction_id = :tid
    ORDER BY l.id DESC
');
$stmtLogs->execute(['tid' => $trxId]);
$logs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

$stmtPayments = $pdo->prepare('
    SELECT
        p.*,
        u.nama_lengkap AS nama_user
    FROM transaction_payments p
    LEFT JOIN users u ON u.id = p.user_id
    WHERE p.transaction_id = :tid
    ORDER BY p.id DESC
');
$stmtPayments->execute(['tid' => $trxId]);
$payments = $stmtPayments->fetchAll(PDO::FETCH_ASSOC);

$stmtWa = $pdo->prepare('
    SELECT *
    FROM wa_notifications
    WHERE transaction_id = :tid
    ORDER BY sent_at DESC, id DESC
');
$stmtWa->execute(['tid' => $trxId]);
$waLogs = $stmtWa->fetchAll(PDO::FETCH_ASSOC);

$waDraft = function_exists('get_coin_laundry_wa_draft')
    ? get_coin_laundry_wa_draft($pdo, $trxId)
    : ['ok' => false];

$sisaTagihan = max(0, (int)$trx['total_bayar'] - (int)$trx['jumlah_dibayar']);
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
        <div>
            <h2 class="card-title">Invoice: <?= e((string)$trx['kode_invoice']) ?></h2>
            <small style="color: var(--ink-muted);">
                <?= e((string)$trx['nama_outlet']) ?> • <?= e((string)$trx['alamat_outlet']) ?> • Telp: <?= e((string)$trx['telp_outlet']) ?>
            </small>
        </div>
        <div class="no-print" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php if ($canOperate): ?>
                <form method="POST" action="transaksi_detail.php?id=<?= $trxId ?>" style="display: inline;">
                    <?= csrf_input() ?>
                    <input type="hidden" name="aksi" value="kirim_ulang_wa">
                    <button type="submit" class="btn btn-outline btn-sm">Siapkan / Kirim Ulang WA</button>
                </form>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="btn btn-pink btn-sm">Cetak Struk / Invoice</button>
            <a href="transaksi.php" class="btn btn-outline btn-sm">Kembali ke Daftar</a>
        </div>
    </div>

    <div class="grid-2" style="margin-bottom: 12px;">
        <div>
            <strong>Informasi Pelanggan</strong><br>
            Nama: <strong><?= e((string)$trx['nama_pelanggan']) ?></strong> (<?= e((string)$trx['kode_pelanggan']) ?>)<br>
            Telepon: <?= e((string)$trx['telp_pelanggan']) ?><br>
            Alamat: <?= e((string)$trx['alamat_pelanggan']) ?><br>
            Mesin Koin: <strong><?= e((string)($trx['nama_mesin'] ?? '-')) ?></strong>
            <?php if (!empty($trx['kode_mesin'])): ?>
                (<?= e((string)$trx['kode_mesin']) ?> • maks. <?= e((string)($trx['kapasitas_kg'] ?? '8')) ?> kg)
            <?php endif; ?>
        </div>
        <div>
            <strong>Status &amp; Waktu Operasional</strong><br>
            Petugas Input: <?= e((string)$trx['nama_petugas']) ?><br>
            Tanggal Masuk: <?= e(format_tanggal((string)$trx['tgl_masuk'])) ?><br>
            Mulai Siklus: <?= e(!empty($trx['started_at']) ? format_tanggal((string)$trx['started_at']) : '-') ?><br>
            Estimasi Selesai: <strong><?= e(!empty($trx['estimated_done_at']) ? format_tanggal((string)$trx['estimated_done_at']) : '-') ?></strong><br>
            Batas Pengambilan: <strong><?= e(format_tanggal((string)$trx['batas_waktu'])) ?></strong><br>
            Status WA: <strong><?= e(strtoupper((string)($trx['wa_status'] ?? 'pending'))) ?></strong>
            <?= !empty($trx['wa_sent_at']) ? '(' . e(format_tanggal((string)$trx['wa_sent_at'])) . ')' : '' ?><br>
            Status Cucian:
            <span class="badge badge-<?= e((string)$trx['status_cucian']) ?>">
                <?= e(ucfirst((string)$trx['status_cucian'])) ?>
            </span>
            Pembayaran:
            <span class="badge badge-<?= e((string)$trx['status_bayar']) ?>">
                <?= e(str_replace('_', ' ', (string)$trx['status_bayar'])) ?>
            </span>
        </div>
    </div>

    <?php if (!empty($trx['catatan'])): ?>
        <div style="background: var(--orange-50); border: 1px solid var(--orange-100); padding: 10px 12px; border-radius: 8px; margin-bottom: 14px; font-size: 13px;">
            <strong>Catatan Transaksi:</strong> <?= e((string)$trx['catatan']) ?>
        </div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Paket Layanan</th>
                    <th>Qty</th>
                    <th>Batas / Durasi</th>
                    <th>Harga Satuan</th>
                    <th>Keterangan Item</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $idx => $it): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td><strong><?= e((string)$it['nama_paket']) ?></strong></td>
                        <td><?= e(format_qty((float)$it['qty'], (string)$it['satuan'])) ?></td>
                        <td>
                            <?= $it['max_kg'] !== null ? 'Maks ' . e((string)$it['max_kg']) . ' kg' : '-' ?>
                            <?= (int)($it['durasi_menit'] ?? 0) > 0 ? ' • ' . (int)$it['durasi_menit'] . ' mnt' : '' ?>
                        </td>
                        <td><?= rupiah((int)$it['harga_satuan']) ?></td>
                        <td><?= e((string)($it['keterangan'] ?? '-')) ?></td>
                        <td><strong><?= rupiah((int)$it['subtotal_item']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px; display: flex; justify-content: flex-end;">
        <div style="min-width: 280px; background: #f8fafc; border: 1px solid var(--line-soft); border-radius: 10px; padding: 14px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                <span>Subtotal</span>
                <span><?= rupiah((int)$trx['subtotal']) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                <span>Diskon (<?= e((string)$trx['tipe_diskon']) ?>)</span>
                <span>- <?= rupiah((int)$trx['diskon_rupiah']) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                <span>Biaya Tambahan</span>
                <span>+ <?= rupiah((int)$trx['biaya_tambahan']) ?></span>
            </div>
            <hr style="border: 0; border-top: 1px solid var(--line-soft); margin: 8px 0;">
            <div style="display: flex; justify-content: space-between; font-size: 16px; margin-bottom: 6px;">
                <strong>Total Bayar</strong>
                <strong><?= rupiah((int)$trx['total_bayar']) ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                <span>Sudah Dibayar</span>
                <strong style="color: var(--emerald-700);"><?= rupiah((int)$trx['jumlah_dibayar']) ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span>Sisa Tagihan</span>
                <strong style="color: var(--orange-700);"><?= rupiah($sisaTagihan) ?></strong>
            </div>
        </div>
    </div>
</div>

<!-- Panel Notifikasi WA Gratis (wa.me + Salin Pesan + Tandai Terkirim Manual) -->
<?php if (!empty($waDraft['ok'])): ?>
<div class="card no-print" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
    <div class="card-header" style="border-bottom-color: #bbf7d0;">
        <h3 class="card-title">Notifikasi WhatsApp (Mode Gratis: wa.me)</h3>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php if (!empty($waDraft['wa_url'])): ?>
                <a href="<?= e((string)$waDraft['wa_url']) ?>" target="_blank" rel="noopener" class="btn btn-blue btn-sm">
                    Buka WhatsApp (wa.me)
                </a>
            <?php endif; ?>
            <button type="button" id="btnCopyWa" class="btn btn-outline btn-sm">Salin Pesan</button>
            <?php if ($canOperate): ?>
                <form method="POST" action="transaksi_detail.php?id=<?= $trxId ?>" style="display: inline;">
                    <?= csrf_input() ?>
                    <input type="hidden" name="aksi" value="tandai_wa_terkirim">
                    <button type="submit" class="btn btn-pink btn-sm">Tandai Terkirim Manual</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <textarea id="waMessageBox" class="form-control" rows="4" readonly><?= e((string)$waDraft['pesan']) ?></textarea>
    <?php if (!empty($waDraft['check_url'])): ?>
        <div style="margin-top: 8px; font-size: 13px;">
            Link publik pelanggan: <a href="<?= e((string)$waDraft['check_url']) ?>" target="_blank" rel="noopener"><?= e((string)$waDraft['check_url']) ?></a>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    const btn = document.getElementById('btnCopyWa');
    const box = document.getElementById('waMessageBox');
    if (!btn || !box) return;
    btn.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(box.value);
            btn.textContent = 'Tersalin!';
            setTimeout(() => { btn.textContent = 'Salin Pesan'; }, 1800);
        } catch (e) {
            box.select();
            document.execCommand('copy');
        }
    });
})();
</script>
<?php endif; ?>

<?php if ($canOperate): ?>
<div class="grid-2 no-print">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Update Status Cucian</h2>
        </div>
        <form method="POST" action="transaksi_detail.php?id=<?= $trxId ?>">
            <?= csrf_input() ?>
            <input type="hidden" name="aksi" value="update_status">

            <div class="form-group" style="margin-bottom: 12px;">
                <label for="status_cucian">Status Cucian Baru</label>
                <select id="status_cucian" name="status_cucian" class="form-control">
                    <?php foreach ($allowedStatusCucian as $sc): ?>
                        <option value="<?= e($sc) ?>" <?= (string)$trx['status_cucian'] === $sc ? 'selected' : '' ?>>
                            <?= e(ucfirst($sc)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label for="catatan_log">Catatan Perubahan Status</label>
                <input
                    type="text"
                    id="catatan_log"
                    name="catatan_log"
                    class="form-control"
                    placeholder="Contoh: siklus cuci selesai &amp; siap dipindah ke dryer"
                >
            </div>

            <button type="submit" class="btn btn-orange">Simpan Status Cucian</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Catat Pembayaran / Pelunasan</h2>
        </div>
        <?php if ($sisaTagihan <= 0): ?>
            <div class="alert alert-success" style="margin-bottom: 0;">
                Tagihan transaksi ini sudah lunas sepenuhnya.
            </div>
        <?php else: ?>
            <form method="POST" action="transaksi_detail.php?id=<?= $trxId ?>">
                <?= csrf_input() ?>
                <input type="hidden" name="aksi" value="tambah_pembayaran">

                <div class="form-grid" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label for="metode_bayar">Metode Bayar</label>
                        <select id="metode_bayar" name="metode_bayar" class="form-control">
                            <option value="tunai">Tunai</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="uang_diterima">Uang Diterima (Sisa: <?= rupiah($sisaTagihan) ?>)</label>
                        <input
                            type="number"
                            id="uang_diterima"
                            name="uang_diterima"
                            class="form-control"
                            min="500"
                            step="500"
                            value="<?= $sisaTagihan ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="keterangan_bayar">Keterangan Pembayaran</label>
                    <input
                        type="text"
                        id="keterangan_bayar"
                        name="keterangan_bayar"
                        class="form-control"
                        placeholder="Contoh: pelunasan saat pengambilan"
                    >
                </div>

                <button type="submit" class="btn btn-blue">Proses Pembayaran</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="grid-2 no-print">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Riwayat Status Cucian</h2>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Perubahan</th>
                        <th>Petugas</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $lg): ?>
                        <tr>
                            <td><?= e(format_tanggal((string)$lg['created_at'])) ?></td>
                            <td>
                                <?= e((string)($lg['status_lama'] ?? 'awal')) ?> &rarr;
                                <strong><?= e((string)$lg['status_baru']) ?></strong>
                            </td>
                            <td><?= e((string)($lg['nama_user'] ?? 'Sistem')) ?></td>
                            <td><?= e((string)($lg['catatan_log'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Riwayat Pembayaran</h2>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Metode</th>
                        <th>Masuk</th>
                        <th>Kembali</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="5">Belum ada pembayaran yang masuk.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($payments as $pay): ?>
                        <tr>
                            <td><?= e(format_tanggal((string)$pay['paid_at'])) ?></td>
                            <td><?= e(strtoupper((string)$pay['metode_bayar'])) ?></td>
                            <td><strong><?= rupiah((int)$pay['nominal_bayar']) ?></strong></td>
                            <td><?= rupiah((int)$pay['kembalian']) ?></td>
                            <td><?= e((string)($pay['nama_user'] ?? 'Sistem')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card no-print">
    <div class="card-header">
        <h2 class="card-title">Log Notifikasi WhatsApp</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>No. WA</th>
                    <th>Status</th>
                    <th>Respon Gateway</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($waLogs)): ?>
                    <tr><td colspan="4">Belum ada pengiriman notifikasi WA.</td></tr>
                <?php endif; ?>
                <?php foreach ($waLogs as $w): ?>
                    <tr>
                        <td><?= e(format_tanggal((string)$w['sent_at'])) ?></td>
                        <td><?= e((string)$w['no_wa']) ?></td>
                        <td><?= e(strtoupper((string)$w['status'])) ?></td>
                        <td><?= e((string)($w['response_raw'] ?? '-')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>