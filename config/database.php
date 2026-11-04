<?php
// config/database.php
// Environment variables take precedence. For local XAMPP development, a
// config/database.local.php file may return the same keys. Keep production
// credentials out of the web root and use a least-privilege DB account.
require_once __DIR__ . '/app_security.php';

$config = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'dbname' => 'mgu_library',
    // Credentials must be supplied through environment variables or the
    // ignored config/database.local.php file. Never fall back to MySQL root.
    'username' => '',
    'password' => '',
];

$local_file = __DIR__ . '/database.local.php';
if (is_readable($local_file)) {
    $local_config = require $local_file;
    if (is_array($local_config)) {
        $config = array_merge($config, array_intersect_key($local_config, $config));
    }
}

$environment = [
    'host' => getenv('DB_HOST') ?: null,
    'port' => getenv('DB_PORT') ?: null,
    'dbname' => getenv('DB_NAME') ?: null,
    'username' => getenv('DB_USERNAME') ?: null,
    'password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : null,
];
foreach ($environment as $key => $value) {
    if ($value !== null && $value !== '') {
        $config[$key] = $key === 'port' ? (int) $value : $value;
    }
}

$host = $config['host'];
$port = (int) $config['port'];
$dbname = $config['dbname'];
$username = $config['username'];
$password = $config['password'];

if (trim((string) $username) === '') {
    error_log('MGU Library database configuration is missing DB_USERNAME.');
    http_response_code(503);
    exit('The library service is temporarily unavailable. Please try again later.');
}

// This creates the connection.
try {
    $pdo_options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ];
    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        $pdo_options[constant('PDO::MYSQL_ATTR_MULTI_STATEMENTS')] = false;
    }
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, $pdo_options);
} catch (PDOException $e) {
    error_log('MGU Library database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('The library service is temporarily unavailable. Please try again later.');
}
?>
