<?php
require_once dirname(__DIR__) . '/config/session_helper.php';
require_once dirname(__DIR__) . '/config/upload_helper.php';

mgu_require_session();
header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Admin login required.']]);
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    http_response_code(403);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Invalid CSRF token.']]);
    exit;
}

if (empty($_FILES['upload']) || !is_array($_FILES['upload'])) {
    http_response_code(400);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'No image file was uploaded.']]);
    exit;
}

$upload_dir = dirname(__DIR__) . '/uploads/page-content';
$basename = mgu_upload_image_file($_FILES['upload'], $upload_dir, 5 * 1024 * 1024);
if ($basename === false || $basename === '') {
    http_response_code(400);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Use a valid JPG, PNG, GIF, or WEBP image up to 5 MB.']]);
    exit;
}

$url = '../uploads/page-content/' . $basename;
echo json_encode([
    'uploaded' => 1,
    'fileName' => $basename,
    'url' => $url,
]);
