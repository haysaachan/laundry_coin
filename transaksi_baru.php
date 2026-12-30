<?php
declare(strict_types=1);

$pageTitle = 'Buat Transaksi Baru';
$pageSubtitle = 'Input transaksi koin multi-item, additional, hitung otomatis pembayaran, dan terbitkan invoice';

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

if (!can_operate_transaction($authUser)) {
    set_flash('error', 'Role Anda tidak memiliki akses untuk membuat transaksi.');
    redirect('transaksi.php');
}

$outlets = $pdo->query('SELECT id, kode_outlet, nama_outlet FROM outlets ORDER BY nama_outlet ASC')->fetchAll(PDO::FETCH_ASSOC);
$customers = $pdo->query('SELECT * FROM customers ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
$packages = $pdo->query('SELECT * FROM packages ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);

$defaultOutletId = (int)($authUser['outlet_id'] ?? ($outlets[0]['id'] ?? 0));
$selectedOutletId = (int)($_POST['outlet_id'] ?? ($_GET['outlet_id'] ?? $defaultOutletId));
$selectedCustomerId = (int)($_POST['customer_id'] ?? 0);
$batasWaktuRaw = (string)($_POST['batas_waktu'] ?? date('Y-m-d\TH:i', strtotime('+2 days')));
$catatanUmum = trim((string)($_POST['catatan'] ?? ''));
$tipeDiskon = (string)($_POST['tipe_diskon'] ?? 'nominal');
$nilaiDiskon = max(0, (int)($_POST['nilai_diskon'] ?? 0));
$biayaTambahan = max(0, (int)($_POST['biaya_tambahan'] ?? 0));
$metodeBayar = (string)($_POST['metode_bayar'] ?? 'tunai');
$uangDiterima = max(0, (int)($_POST['uang_diterima'] ?? 0));
$pakaiHadiahLoyalitas = !empty($_POST['pakai_hadiah_loyalitas']) && (string)$_POST['pakai_hadiah_loyalitas'] === '1';

$allowedDiskon = ['nominal', 'persen'];
if (!in_array($tipeDiskon, $allowedDiskon, true)) {
    $tipeDiskon = 'nominal';
}
$allowedMetode = ['tunai', 'qris', 'transfer'];
if (!in_array($metodeBayar, $allowedMetode, true)) {
    $metodeBayar = 'tunai';
}

$customerMap = [];
$loyaltyByCustomer = [];
foreach ($customers as $c) {
    $cid = (int)$c['id'];
    $c['nama'] = (string)($c['nama'] ?? ('Pelanggan #' . $cid));
    $c['telepon'] = (string)($c['telepon'] ?? '');
    $c['outlet_id'] = isset($c['outlet_id']) && $c['outlet_id'] !== '' ? (int)$c['outlet_id'] : null;
    $diklaim = (int)($c['loyalty_claimed_cycles'] ?? 0);
    $loyaltyByCustomer[$cid] = ambil_status_loyalitas_pelanggan($pdo, $cid, $diklaim);
    $customerMap[$cid] = $c;
}
$customers = array_values($customerMap);

$packageMap = [];
$hargaCuciKoin = 0;
$hargaKeringKoin = 0;
foreach ($packages as $pkg) {
    $harga = (int)($pkg['harga_satuan'] ?? $pkg['harga'] ?? $pkg['tarif'] ?? $pkg['harga_paket'] ?? 0);
    $namaPaket = (string)($pkg['nama_paket'] ?? $pkg['nama'] ?? ('Paket #' . $pkg['id']));
    $pkg['harga_satuan'] = $harga;
    $pkg['nama_paket'] = $namaPaket;
    $pkg['satuan'] = (string)($pkg['satuan'] ?? 'siklus');
    $packageMap[(int)$pkg['id']] = $pkg;

    $namaLower = strtolower($namaPaket);
    if ($hargaCuciKoin === 0 && str_contains($namaLower, 'cuci')) {
        $hargaCuciKoin = $harga;
    }
    if ($hargaKeringKoin === 0 && str_contains($namaLower, 'kering')) {
        $hargaKeringKoin = $harga;
    }
}
$packages = array_values($packageMap);
$potonganGiftStandar = $hargaCuciKoin + $hargaKeringKoin;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token keamanan tidak valid.';
    }

    $outletId = (int)($_POST['outlet_id'] ?? 0);
    $customerId = (int)($_POST['customer_id'] ?? 0);
    $batasWaktuTs = strtotime((string)($_POST['batas_waktu'] ?? ''));
    $batasWaktuSql = $batasWaktuTs !== false ? date('Y-m-d H:i:s', $batasWaktuTs) : date('Y-m-d H:i:s', strtotime('+2 days'));

    if ($outletId <= 0) {
        $errors[] = 'Outlet wajib dipilih.';
    }
    if ($customerId <= 0) {
        $errors[] = 'Pelanggan wajib dipilih.';
    }

    $itemPkgIds = $_POST['item_package_id'] ?? [];
    $itemQtys = $_POST['item_qty'] ?? [];
    $itemNotes = $_POST['item_keterangan'] ?? [];

    $parsedItems = [];
    $subtotal = 0;

    if (is_array($itemPkgIds)) {
        foreach ($itemPkgIds as $i => $pkgIdRaw) {
            $pkgId = (int)$pkgIdRaw;
            $qty = max(0, (int)round((float)($itemQtys[$i] ?? 0)));
            $ket = trim((string)($itemNotes[$i] ?? ''));

            if ($pkgId <= 0 || $qty <= 0) {
                continue;
            }
            if (!isset($packageMap[$pkgId])) {
                $errors[] = 'Paket layanan tidak ditemukan.';
                continue;
            }

            $harga = (int)$packageMap[$pkgId]['harga_satuan'];
            $subItem = $qty * $harga;
            $subtotal += $subItem;

            $parsedItems[] = [
                'package_id'    => $pkgId,
                'qty'           => $qty,
                'harga_satuan'  => $harga,
                'subtotal_item' => $subItem,
                'keterangan'    => $ket !== '' ? $ket : null,
            ];
        }
    }

    if (empty($parsedItems)) {
        $errors[] = 'Minimal harus ada 1 item siklus koin atau additional dengan qty >= 1.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $potonganGift = 0;
            $giftTerpakai = false;

            if ($pakaiHadiahLoyalitas && $customerId > 0) {
                $stmtCust = $pdo->prepare('SELECT loyalty_claimed_cycles FROM customers WHERE id = :id FOR UPDATE');
                $stmtCust->execute(['id' => $customerId]);
                $claimedNow = (int)($stmtCust->fetchColumn() ?: 0);
                $loyalNow = ambil_status_loyalitas_pelanggan($pdo, $customerId, $claimedNow);

                if ($loyalNow['hadiah_tersedia'] > 0) {
                    $potonganGift = $potonganGiftStandar > 0 ? $potonganGiftStandar : $subtotal;
                    $giftTerpakai = true;

                    $stmtClaim = $pdo->prepare('
                        UPDATE customers
                        SET loyalty_claimed_cycles = loyalty_claimed_cycles + 1,
                            loyalty_bonus_available = 0
                        WHERE id = :id
                    ');
                    $stmtClaim->execute(['id' => $customerId]);
                } else {
                    throw new RuntimeException('Pelanggan belum memenuhi 10 transaksi selesai/diambil untuk klaim gift.');
                }
            }

            $diskonAwal = $tipeDiskon === 'persen'
                ? (int)round($subtotal * min(100, max(0, $nilaiDiskon)) / 100)
                : min($subtotal, $nilaiDiskon);

            $diskonRupiah = min($subtotal, $diskonAwal + $potonganGift);
            $totalBayar = max(0, $subtotal - $diskonRupiah + $biayaTambahan);
            $nominalMasuk = min($totalBayar, $uangDiterima);
            $kembalian = max(0, $uangDiterima - $totalBayar);

            if ($nominalMasuk <= 0) {
                $statusBayar = 'belum_dibayar';
            } elseif ($nominalMasuk < $totalBayar) {
                $statusBayar = 'sebagian';
            } else {
                $statusBayar = 'dibayar';
            }

            $stmtOut = $pdo->prepare('SELECT kode_outlet FROM outlets WHERE id = :id LIMIT 1');
            $stmtOut->execute(['id' => $outletId]);
            $kodeOutlet = (string)($stmtOut->fetchColumn() ?: 'OUT');

            $tglPrefix = date('Ymd');
            $kodeInvoice = 'INV/' . $kodeOutlet . '/' . $tglPrefix . '/' . random_int(1000, 9999);

            $catatanFinal = $catatanUmum;
            if ($giftTerpakai) {
                $tagGift = '[Gift Loyalitas 10x: Gratis 1 Cuci 8kg + 1 Kering 8kg]';
                $catatanFinal = $catatanFinal !== '' ? ($catatanFinal . ' ' . $tagGift) : $tagGift;
            }

            $stmtIns = $pdo->prepare('
                INSERT INTO transactions (
                    kode_invoice, outlet_id, customer_id, user_id, machine_id,
                    tgl_masuk, started_at, estimated_done_at, batas_waktu,
                    status_cucian, status_bayar, subtotal, tipe_diskon, nilai_diskon,
                    diskon_rupiah, biaya_tambahan, total_bayar, jumlah_dibayar, kembalian,
                    tgl_bayar, catatan
                ) VALUES (
                    :kode_invoice, :outlet_id, :customer_id, :user_id, :machine_id,
                    NOW(), NOW(), :estimated_done_at, :batas_waktu,
                    :status_cucian, :status_bayar, :subtotal, :tipe_diskon, :nilai_diskon,
                    :diskon_rupiah, :biaya_tambahan, :total_bayar, :jumlah_dibayar, :kembalian,
                    :tgl_bayar, :catatan
                )
            ');

            $estDone = date('Y-m-d H:i:s', strtotime('+2 hours'));
            $stmtIns->execute([
                'kode_invoice'      => $kodeInvoice,
                'outlet_id'         => $outletId,
                'customer_id'       => $customerId,
                'user_id'           => (int)$authUser['id'],
                'machine_id'        => null,
                'estimated_done_at' => $estDone,
                'batas_waktu'       => $batasWaktuSql,
                'status_cucian'     => 'baru',
                'status_bayar'      => $statusBayar,
                'subtotal'          => $subtotal,
                'tipe_diskon'       => $tipeDiskon,
                'nilai_diskon'      => $nilaiDiskon,
                'diskon_rupiah'     => $diskonRupiah,
                'biaya_tambahan'    => $biayaTambahan,
                'total_bayar'       => $totalBayar,
                'jumlah_dibayar'    => $nominalMasuk,
                'kembalian'         => $kembalian,
                'tgl_bayar'         => $statusBayar === 'dibayar' ? date('Y-m-d H:i:s') : null,
                'catatan'           => $catatanFinal !== '' ? $catatanFinal : null,
            ]);

            $trxId = (int)$pdo->lastInsertId();

            $stmtItem = $pdo->prepare('
                INSERT INTO transaction_items (
                    transaction_id, package_id, qty, harga_satuan, subtotal_item, keterangan
                ) VALUES (
                    :transaction_id, :package_id, :qty, :harga_satuan, :subtotal_item, :keterangan
                )
            ');
            foreach ($parsedItems as $it) {
                $stmtItem->execute([
                    'transaction_id' => $trxId,
                    'package_id'     => $it['package_id'],
                    'qty'            => $it['qty'],
                    'harga_satuan'   => $it['harga_satuan'],
                    'subtotal_item'  => $it['subtotal_item'],
                    'keterangan'     => $it['keterangan'],
                ]);
            }

            if ($nominalMasuk > 0) {
                $stmtPay = $pdo->prepare('
                    INSERT INTO transaction_payments (
                        transaction_id, user_id, metode_bayar, nominal_bayar, uang_diterima, kembalian, keterangan, paid_at
                    ) VALUES (
                        :transaction_id, :user_id, :metode_bayar, :nominal_bayar, :uang_diterima, :kembalian, :keterangan, NOW()
                    )
                ');
                $stmtPay->execute([
                    'transaction_id' => $trxId,
                    'user_id'        => (int)$authUser['id'],
                    'metode_bayar'   => $metodeBayar,
                    'nominal_bayar'  => $nominalMasuk,
                    'uang_diterima'  => $uangDiterima,
                    'kembalian'      => $kembalian,
                    'keterangan'     => $giftTerpakai ? 'Pembayaran awal (klaim gift loyalitas 10x)' : 'Pembayaran awal transaksi',
                ]);
            }

            $stmtLog = $pdo->prepare('
                INSERT INTO transaction_status_logs (
                    transaction_id, user_id, status_lama, status_baru, catatan_log
                ) VALUES (
                    :transaction_id, :user_id, NULL, :status_baru, :catatan_log
                )
            ');
            $stmtLog->execute([
                'transaction_id' => $trxId,
                'user_id'        => (int)$authUser['id'],
                'status_baru'    => 'baru',
                'catatan_log'    => $giftTerpakai
                    ? 'Transaksi dibuat dengan klaim Gift Loyalitas 10x (1 Cuci 8kg + 1 Kering 8kg)'
                    : 'Transaksi dibuat tanpa pemilihan mesin',
            ]);

            $pdo->commit();
            set_flash('success', 'Transaksi ' . $kodeInvoice . ' berhasil dibuat.');
            redirect('transaksi_detail.php?id=' . $trxId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal menyimpan transaksi: ' . $e->getMessage();
        }
    }
}
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" action="transaksi_baru.php" id="formTransaksiBaru">
    <?= csrf_input() ?>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">1. Data Pelanggan, Outlet &amp; Jadwal</h2>
                <small style="color: var(--ink-muted);">Dropdown pelanggan difilter per cabang; gift loyalitas aktif setelah 10 transaksi selesai/diambil.</small>
            </div>
            <a href="pelanggan.php" class="btn btn-outline btn-sm">+ Pelanggan Baru</a>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="outlet_id">Outlet</label>
                <select id="outlet_id" name="outlet_id" class="form-control" required>
                    <?php foreach ($outlets as $o): ?>
                        <option value="<?= (int)$o['id'] ?>" <?= $selectedOutletId === (int)$o['id'] ? 'selected' : '' ?>>
                            <?= e((string)$o['nama_outlet']) ?> (<?= e((string)$o['kode_outlet']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="customer_id">Pelanggan</label>
                <select id="customer_id" name="customer_id" class="form-control" required>
                    <option value="">-- Pilih Pelanggan --</option>
                    <?php foreach ($customers as $c): ?>
                        <?php $loy = $loyaltyByCustomer[(int)$c['id']] ?? ['hadiah_tersedia' => 0, 'label_progres' => '0/10']; ?>
                        <option
                            value="<?= (int)$c['id'] ?>"
                            data-outlet="<?= $c['outlet_id'] !== null ? (int)$c['outlet_id'] : '' ?>"
                            data-gift="<?= (int)$loy['hadiah_tersedia'] ?>"
                            data-progress="<?= e((string)$loy['label_progres']) ?>"
                            <?= $selectedCustomerId === (int)$c['id'] ? 'selected' : '' ?>
                        >
                            <?= e((string)$c['nama']) ?> — <?= e((string)$c['telepon']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small id="infoLoyalitas" style="color: var(--ink-muted);">Pilih pelanggan untuk melihat progres 10x.</small>
            </div>

            <div class="form-group">
                <label for="batas_waktu">Batas Waktu Pengambilan</label>
                <input type="datetime-local" id="batas_waktu" name="batas_waktu" class="form-control" value="<?= e($batasWaktuRaw) ?>">
            </div>

            <div class="form-group">
                <label for="catatan">Catatan Umum Cucian</label>
                <input type="text" id="catatan" name="catatan" class="form-control" value="<?= e($catatanUmum) ?>" placeholder="Contoh: cuci saja / cuci + kering">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">2. Item Layanan (Cuci Koin / Kering Koin / Additional)</h2>
            <button type="button" id="btnAddItem" class="btn btn-orange btn-sm">+ Tambah Item</button>
        </div>

        <div class="table-responsive">
            <table class="table" id="itemsTable">
                <thead>
                    <tr>
                        <th style="width: 38%;">Paket Layanan</th>
                        <th style="width: 14%;">Qty</th>
                        <th style="width: 16%;">Harga Satuan</th>
                        <th style="width: 16%;">Subtotal</th>
                        <th style="width: 16%;">Catatan</th>
                    </tr>
                </thead>
                <tbody id="itemsBody">
                    <tr>
                        <td>
                            <select name="item_package_id[]" class="form-control pkg-select">
                                <option value="">-- Pilih Paket --</option>
                                <?php foreach ($packages as $pkg): ?>
                                    <option value="<?= (int)$pkg['id'] ?>" data-price="<?= (int)$pkg['harga_satuan'] ?>">
                                        <?= e((string)$pkg['nama_paket']) ?> (Rp <?= number_format((int)$pkg['harga_satuan'], 0, ',', '.') ?>/<?= e((string)$pkg['satuan']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="number" name="item_qty[]" class="form-control qty-input" min="0" step="1" value="1"></td>
                        <td class="price-cell">Rp 0</td>
                        <td class="sub-cell"><strong>Rp 0</strong></td>
                        <td><input type="text" name="item_keterangan[]" class="form-control" placeholder="Opsional"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">3. Diskon, Biaya Tambahan &amp; Pembayaran</h2>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="tipe_diskon">Tipe Diskon</label>
                    <select id="tipe_diskon" name="tipe_diskon" class="form-control">
                        <option value="nominal" <?= $tipeDiskon === 'nominal' ? 'selected' : '' ?>>Nominal (Rp)</option>
                        <option value="persen" <?= $tipeDiskon === 'persen' ? 'selected' : '' ?>>Persen (%)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="nilai_diskon">Nilai Diskon</label>
                    <input type="number" id="nilai_diskon" name="nilai_diskon" class="form-control" min="0" value="<?= $nilaiDiskon ?>">
                </div>
                <div class="form-group">
                    <label for="biaya_tambahan">Biaya Tambahan (Rp)</label>
                    <input type="number" id="biaya_tambahan" name="biaya_tambahan" class="form-control" min="0" step="500" value="<?= $biayaTambahan ?>">
                </div>
                <div class="form-group">
                    <label for="metode_bayar">Metode Bayar</label>
                    <select id="metode_bayar" name="metode_bayar" class="form-control">
                        <option value="tunai" <?= $metodeBayar === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                        <option value="qris" <?= $metodeBayar === 'qris' ? 'selected' : '' ?>>QRIS</option>
                        <option value="transfer" <?= $metodeBayar === 'transfer' ? 'selected' : '' ?>>Transfer Bank</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="uang_diterima">Uang Diterima (0 jika belum bayar)</label>
                    <input type="number" id="uang_diterima" name="uang_diterima" class="form-control" min="0" step="500" value="<?= $uangDiterima ?>">
                </div>
                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:8px; margin-top:22px;">
                        <input
                            type="checkbox"
                            id="pakai_hadiah_loyalitas"
                            name="pakai_hadiah_loyalitas"
                            value="1"
                            <?= $pakaiHadiahLoyalitas ? 'checked' : '' ?>
                            disabled
                        >
                        <span>Pakai Gift 10x (Gratis 1 Cuci 8kg + 1 Kering 8kg)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">4. Ringkasan Kalkulasi</h2>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                <span>Subtotal</span><strong id="sumSubtotal">Rp 0</strong>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                <span>Diskon + Gift Loyalitas</span><strong id="sumDiskon">Rp 0</strong>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                <span>Total Bayar</span><strong id="sumTotal">Rp 0</strong>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:16px;">
                <span>Kembalian</span><strong id="sumKembali">Rp 0</strong>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-blue">Simpan &amp; Terbitkan Invoice</button>
                <a href="transaksi.php" class="btn btn-outline">Batal</a>
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    const outletSelect = document.getElementById('outlet_id');
    const customerSelect = document.getElementById('customer_id');
    const infoLoyalitas = document.getElementById('infoLoyalitas');
    const giftCheckbox = document.getElementById('pakai_hadiah_loyalitas');
    const itemsBody = document.getElementById('itemsBody');
    const btnAddItem = document.getElementById('btnAddItem');
    const potonganGiftStandar = <?= (int)$potonganGiftStandar ?>;

    const fmtRp = (n) => 'Rp ' + Math.max(0, Math.round(n)).toLocaleString('id-ID');

    function syncLoyaltyUI() {
        const opt = customerSelect?.selectedOptions?.[0];
        if (!opt || opt.value === '') {
            if (infoLoyalitas) infoLoyalitas.textContent = 'Pilih pelanggan untuk melihat progres 10x.';
            if (giftCheckbox) {
                giftCheckbox.checked = false;
                giftCheckbox.disabled = true;
            }
            return;
        }
        const giftCount = Number(opt.dataset.gift || 0);
        const progress = opt.dataset.progress || '0/10';
        if (giftCount > 0) {
            if (infoLoyalitas) infoLoyalitas.textContent = 'Loyalitas ' + progress + ' — Gift siap (' + giftCount + 'x Cuci 8kg + Kering 8kg).';
            if (giftCheckbox) giftCheckbox.disabled = false;
        } else {
            if (infoLoyalitas) infoLoyalitas.textContent = 'Loyalitas ' + progress + ' selesai/diambil (butuh 10x untuk gift).';
            if (giftCheckbox) {
                giftCheckbox.checked = false;
                giftCheckbox.disabled = true;
            }
        }
    }

    function filterCustomersByOutlet() {
        if (!outletSelect || !customerSelect) return;
        const oid = outletSelect.value;
        const opts = Array.from(customerSelect.options).filter((o) => o.value !== '');
        const hasOutletMapping = opts.some((o) => o.dataset.outlet !== '');
        const matchingCount = opts.filter((o) => o.dataset.outlet === oid).length;

        let selectedStillVisible = false;
        Array.from(customerSelect.options).forEach((opt) => {
            if (opt.value === '') {
                opt.hidden = false;
                opt.disabled = false;
                return;
            }
            let show = true;
            if (hasOutletMapping && matchingCount > 0) {
                show = opt.dataset.outlet === oid || opt.dataset.outlet === '';
            }
            opt.hidden = !show;
            opt.disabled = !show;
            if (show && opt.selected) selectedStillVisible = true;
        });

        if (!selectedStillVisible) {
            customerSelect.value = '';
        }
        syncLoyaltyUI();
    }

    function recalc() {
        let subtotal = 0;
        itemsBody.querySelectorAll('tr').forEach((tr) => {
            const sel = tr.querySelector('.pkg-select');
            const qtyEl = tr.querySelector('.qty-input');
            const priceCell = tr.querySelector('.price-cell');
            const subCell = tr.querySelector('.sub-cell');

            const price = Number(sel?.selectedOptions?.[0]?.dataset?.price || 0);
            let qty = Math.max(0, Math.round(Number(qtyEl?.value || 0)));
            if (qtyEl && String(qty) !== String(qtyEl.value) && qtyEl.value !== '') {
                qtyEl.value = String(qty);
            }
            const sub = price * qty;
            subtotal += sub;

            if (priceCell) priceCell.textContent = fmtRp(price);
            if (subCell) subCell.innerHTML = '<strong>' + fmtRp(sub) + '</strong>';
        });

        const tipeDiskon = document.getElementById('tipe_diskon')?.value || 'nominal';
        const nilaiDiskon = Math.max(0, Number(document.getElementById('nilai_diskon')?.value || 0));
        const biayaTambahan = Math.max(0, Number(document.getElementById('biaya_tambahan')?.value || 0));
        const uangDiterima = Math.max(0, Number(document.getElementById('uang_diterima')?.value || 0));

        const diskonAwal = tipeDiskon === 'persen'
            ? Math.round(subtotal * Math.min(100, nilaiDiskon) / 100)
            : Math.min(subtotal, nilaiDiskon);

        const giftAktif = Boolean(giftCheckbox && !giftCheckbox.disabled && giftCheckbox.checked);
        const potonganGift = giftAktif ? (potonganGiftStandar > 0 ? potonganGiftStandar : subtotal) : 0;
        const diskonTotal = Math.min(subtotal, diskonAwal + potonganGift);

        const total = Math.max(0, subtotal - diskonTotal + biayaTambahan);
        const kembali = Math.max(0, uangDiterima - total);

        document.getElementById('sumSubtotal').textContent = fmtRp(subtotal);
        document.getElementById('sumDiskon').textContent = fmtRp(diskonTotal);
        document.getElementById('sumTotal').textContent = fmtRp(total);
        document.getElementById('sumKembali').textContent = fmtRp(kembali);
    }

    btnAddItem?.addEventListener('click', () => {
        const firstRow = itemsBody.querySelector('tr');
        if (!firstRow) return;
        const clone = firstRow.cloneNode(true);
        clone.querySelector('.pkg-select').value = '';
        const qtyInput = clone.querySelector('.qty-input');
        qtyInput.step = '1';
        qtyInput.value = '1';
        clone.querySelector('.price-cell').textContent = 'Rp 0';
        clone.querySelector('.sub-cell').innerHTML = '<strong>Rp 0</strong>';
        clone.querySelector('input[name="item_keterangan[]"]').value = '';
        itemsBody.appendChild(clone);
    });

    itemsBody?.addEventListener('change', recalc);
    itemsBody?.addEventListener('input', recalc);
    ['tipe_diskon', 'nilai_diskon', 'biaya_tambahan', 'uang_diterima', 'pakai_hadiah_loyalitas'].forEach((id) => {
        document.getElementById(id)?.addEventListener('input', recalc);
        document.getElementById(id)?.addEventListener('change', recalc);
    });

    customerSelect?.addEventListener('change', () => {
        syncLoyaltyUI();
        recalc();
    });

    outletSelect?.addEventListener('change', () => {
        filterCustomersByOutlet();
        recalc();
    });

    filterCustomersByOutlet();
    recalc();
})();
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>