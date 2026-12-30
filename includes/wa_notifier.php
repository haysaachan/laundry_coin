<?php
declare(strict_types=1);

function normalize_wa_number(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    if (str_starts_with($digits, '8')) {
        return '62' . $digits;
    }
    return $digits;
}

function build_coin_laundry_wa_message(array $trx, string $checkStatusBaseUrl = ''): string
{
    $nama    = trim((string)($trx['nama_pelanggan'] ?? 'Kak'));
    $invoice = (string)($trx['kode_invoice'] ?? '-');
    $outlet  = (string)($trx['nama_outlet'] ?? 'Laundry Koin');
    $mesin   = !empty($trx['kode_mesin']) ? " (Mesin {$trx['kode_mesin']})" : '';

    $lines = [
        "Halo Kak {$nama}, titipan cuciannya sudah selesai nih{$mesin}.",
        "Silakan diambil ya — Kode Invoice: {$invoice} ({$outlet}).",
    ];

    if ($checkStatusBaseUrl !== '') {
        $sep = str_contains($checkStatusBaseUrl, '?') ? '&' : '?';
        $lines[] = 'Cek status: ' . $checkStatusBaseUrl . $sep . 'invoice=' . rawurlencode($invoice);
    }

    $lines[] = 'Terima kasih!';

    return implode("\n", $lines);
}

function build_wa_me_url(string $phone, string $message): string
{
    $noWa = normalize_wa_number($phone);
    if ($noWa === '') {
        return '';
    }
    return 'https://wa.me/' . $noWa . '?text=' . rawurlencode($message);
}

function get_coin_laundry_wa_draft(PDO $pdo, int $transactionId): array
{
    $cfg = require __DIR__ . '/../config/wa.php';

    $stmt = $pdo->prepare('
        SELECT
            t.id,
            t.kode_invoice,
            t.wa_status,
            t.wa_sent_at,
            c.nama AS nama_pelanggan,
            c.telepon,
            o.nama_outlet,
            m.kode_mesin
        FROM transactions t
        INNER JOIN customers c ON c.id = t.customer_id
        INNER JOIN outlets o ON o.id = t.outlet_id
        LEFT JOIN machines m ON m.id = t.machine_id
        WHERE t.id = :id
        LIMIT 1
    ');
    $stmt->execute(['id' => $transactionId]);
    $trx = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($trx === false) {
        return ['ok' => false, 'message' => 'Transaksi tidak ditemukan.'];
    }

    $noWa = normalize_wa_number((string)$trx['telepon']);
    if ($noWa === '') {
        return ['ok' => false, 'message' => 'Nomor WA pelanggan belum valid.'];
    }

    $checkUrl = trim((string)($cfg['check_status_url'] ?? ''));
    $pesan = build_coin_laundry_wa_message($trx, $checkUrl);
    $waUrl = build_wa_me_url($noWa, $pesan);

    return [
        'ok'       => true,
        'mode'     => (string)($cfg['mode'] ?? 'wa_me'),
        'no_wa'    => $noWa,
        'invoice'  => (string)$trx['kode_invoice'],
        'pesan'    => $pesan,
        'wa_url'   => $waUrl,
        'check_url'=> $checkUrl !== '' ? ($checkUrl . (str_contains($checkUrl, '?') ? '&' : '?') . 'invoice=' . rawurlencode((string)$trx['kode_invoice'])) : '',
    ];
}

function prepare_or_send_coin_laundry_wa(PDO $pdo, int $transactionId, bool $markManualSent = false): array
{
    $cfg = require __DIR__ . '/../config/wa.php';
    $mode = (string)($cfg['mode'] ?? 'wa_me');

    $draft = get_coin_laundry_wa_draft($pdo, $transactionId);
    if (!$draft['ok']) {
        return $draft;
    }

    $noWa    = (string)$draft['no_wa'];
    $pesan   = (string)$draft['pesan'];
    $waUrl   = (string)$draft['wa_url'];

    if ($mode !== 'api') {
        $statusDb  = $markManualSent ? 'sent' : 'pending';
        $statusLog = $markManualSent ? 'sent' : 'failed';
        $rawLog    = $markManualSent ? 'SENT_MANUAL_WA_ME' : 'READY_WA_ME_NO_API';

        // Catatan: jika kolom ENUM wa_notifications.status hanya ('sent','failed'), pakai 'failed' untuk pending
        $logStatus = $markManualSent ? 'sent' : 'failed';

        $pdo->prepare('
            INSERT INTO wa_notifications (transaction_id, no_wa, pesan, status, response_raw)
            VALUES (:trx_id, :no_wa, :pesan, :status, :raw)
        ')->execute([
            'trx_id' => $transactionId,
            'no_wa'  => $noWa,
            'pesan'  => $pesan,
            'status' => $logStatus,
            'raw'    => $rawLog,
        ]);

        if ($markManualSent) {
            $pdo->prepare('UPDATE transactions SET wa_status = "sent", wa_sent_at = NOW() WHERE id = :id')
                ->execute(['id' => $transactionId]);
        } else {
            $pdo->prepare('UPDATE transactions SET wa_status = :st WHERE id = :id')
                ->execute(['st' => $statusDb, 'id' => $transactionId]);
        }

        return [
            'ok'      => true,
            'mode'    => 'wa_me',
            'message' => $markManualSent
                ? 'Pengiriman WA via wa.me ditandai sudah terkirim.'
                : 'Draft pesan WA siap dibuka via wa.me (gratis, tanpa API).',
            'pesan'   => $pesan,
            'wa_url'  => $waUrl,
        ];
    }

    $endpoint = trim((string)($cfg['endpoint'] ?? ''));
    if ($endpoint === '') {
        return [
            'ok'      => false,
            'mode'    => 'api',
            'message' => 'Endpoint API WA belum diisi. Gunakan mode wa_me untuk gratis.',
            'pesan'   => $pesan,
            'wa_url'  => $waUrl,
        ];
    }

    $payload = json_encode([
        'sender'  => (string)($cfg['sender'] ?? ''),
        'number'  => $noWa,
        'message' => $pesan,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => (int)($cfg['timeout'] ?? 15),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . (string)($cfg['api_key'] ?? ''),
        ],
    ]);

    $response = curl_exec($ch);
    $curlErr  = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $isSuccess = ($curlErr === '' && $httpCode >= 200 && $httpCode < 300);
    $statusLog = $isSuccess ? 'sent' : 'failed';
    $rawLog    = $curlErr !== '' ? "CURL_ERR: {$curlErr}" : "HTTP {$httpCode}: {$response}";

    $pdo->prepare('
        INSERT INTO wa_notifications (transaction_id, no_wa, pesan, status, response_raw)
        VALUES (:trx_id, :no_wa, :pesan, :status, :raw)
    ')->execute([
        'trx_id' => $transactionId,
        'no_wa'  => $noWa,
        'pesan'  => $pesan,
        'status' => $statusLog,
        'raw'    => $rawLog,
    ]);

    $pdo->prepare('UPDATE transactions SET wa_status = :st, wa_sent_at = :sent WHERE id = :id')
        ->execute([
            'st'   => $isSuccess ? 'sent' : 'failed',
            'sent' => $isSuccess ? date('Y-m-d H:i:s') : null,
            'id'   => $transactionId,
        ]);

    return [
        'ok'      => $isSuccess,
        'mode'    => 'api',
        'message' => $isSuccess ? 'Notifikasi WA berhasil dikirim otomatis.' : 'Gagal kirim WA: ' . $rawLog,
        'pesan'   => $pesan,
        'wa_url'  => $waUrl,
    ];
}