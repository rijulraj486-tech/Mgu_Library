<?php
require_once '../config/session_helper.php';

mgu_require_session();
require_once '../config/database.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$logged_in = false;
$username = null;

if (isset($_SESSION['admin_logged_in'], $_SESSION['admin_id'], $_SESSION['admin_username']) && $_SESSION['admin_logged_in'] === true) {
    $stmt = $pdo->prepare('SELECT id, username FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin_row = $stmt->fetch();
    if ($admin_row && $admin_row['username'] === $_SESSION['admin_username']) {
        $logged_in = true;
        $username = $admin_row['username'];
    } else {
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_username'], $_SESSION['admin_id']);
    }
}

echo json_encode([
    'logged_in' => $logged_in,
    'username' => $username,
]);
