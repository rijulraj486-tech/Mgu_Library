<?php

// Koha integration settings. Keep real credentials outside versioned page code:
// either set environment variables or create config/koha.local.php returning an array.
$koha_config = [
    'base_url' => getenv('KOHA_BASE_URL') ?: '',
    'client_id' => getenv('KOHA_CLIENT_ID') ?: '',
    'client_secret' => getenv('KOHA_CLIENT_SECRET') ?: '',
    'library_id' => getenv('KOHA_LIBRARY_ID') ?: '',
    'verify_tls' => getenv('KOHA_VERIFY_TLS') !== '0',
    'timeout' => (int) (getenv('KOHA_TIMEOUT') ?: 20),
];

$koha_local_config_file = __DIR__ . '/koha.local.php';
if (is_readable($koha_local_config_file)) {
    $koha_local_config = require $koha_local_config_file;
    if (is_array($koha_local_config)) {
        $koha_config = array_merge($koha_config, $koha_local_config);
    }
}

return $koha_config;
