<?php
// config/mail.php
// Load mail settings from a local machine-only file and/or environment variables.
// Environment variables take precedence so deployment can override local development settings.

$config = [
    'host' => '',
    'port' => 587,
    'username' => '',
    'password' => '',
    'encryption' => 'tls',
    'from_address' => '',
    'from_name' => 'MGU Library Admin',
    'contact_to' => 'library@mgu.ac.in',
];

$local_paths = [
    '/opt/lampp/etc/mgu_library_mail.php',
    // Retained for local development. Production credentials should use
    // environment variables or the non-webroot /opt/lampp path above.
    __DIR__ . '/mail.local.php',
    rtrim((string) getenv('HOME'), '/\\') . '/.mgu_library_mail.php',
];

foreach ($local_paths as $local_path) {
    if ($local_path && is_file($local_path)) {
        $local_config = require $local_path;
        if (is_array($local_config)) {
            $config = array_merge($config, array_filter($local_config, static function ($value) {
                return $value !== null && $value !== '';
            }));
        }
        break;
    }
}

$env_overrides = [
    'host' => getenv('MAIL_HOST') ?: null,
    'port' => getenv('MAIL_PORT') !== false && getenv('MAIL_PORT') !== '' ? (int) getenv('MAIL_PORT') : null,
    'username' => getenv('MAIL_USERNAME') ?: null,
    'password' => getenv('MAIL_PASSWORD') ?: null,
    'encryption' => getenv('MAIL_ENCRYPTION') ? strtolower((string) getenv('MAIL_ENCRYPTION')) : null,
    'from_address' => getenv('MAIL_FROM_ADDRESS') ?: null,
    'from_name' => getenv('MAIL_FROM_NAME') ?: null,
    'contact_to' => getenv('MAIL_CONTACT_TO') ?: null,
];

foreach ($env_overrides as $key => $value) {
    if ($value !== null && $value !== '') {
        $config[$key] = $value;
    }
}

return $config;
