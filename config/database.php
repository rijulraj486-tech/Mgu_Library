<?php
// config/database.php
// Environment variables take precedence. For local XAMPP development, a
// config/database.local.php file may return the same keys. Keep production
// credentials out of the web root and use a least-privilege DB account.
$config = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'dbname' => 'mgu_library',
    'username' => 'root',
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

// This creates the connection.
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log('MGU Library database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('The library service is temporarily unavailable. Please try again later.');
}
?>
