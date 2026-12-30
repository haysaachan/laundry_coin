<?php
declare(strict_types=1);

return [
    // 'wa_me' = gratis tanpa API (buka WhatsApp Web/HP + copy pesan + konfirmasi manual)
    // 'api'   = opsional jika suatu saat pakai gateway API berbayar
    'mode'            => getenv('WA_MODE') ?: 'wa_me',
    'check_status_url'=> getenv('WA_CHECK_STATUS_URL') ?: 'http://localhost/laundry_management/cek_status.php',
    'endpoint'        => getenv('WA_GATEWAY_URL') ?: '',
    'api_key'         => getenv('WA_GATEWAY_KEY') ?: '',
    'sender'          => getenv('WA_GATEWAY_SENDER') ?: '',
    'timeout'         => 15,
];