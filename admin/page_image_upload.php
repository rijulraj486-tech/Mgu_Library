<?php
require_once dirname(__DIR__) . '/config/session_helper.php';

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

$file = $_FILES['upload'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Image upload failed.']]);
    exit;
}

if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Image size must be 5 MB or less.']]);
    exit;
}

$tmp_name = (string) ($file['tmp_name'] ?? '');
$image_info = @getimagesize($tmp_name);
if ($image_info === false) {
    http_response_code(400);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Only image files are allowed.']]);
    exit;
}

$mime_to_ext = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];

$mime = $image_info['mime'] ?? '';
if (!isset($mime_to_ext[$mime])) {
    http_response_code(400);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Allowed formats: JPG, PNG, GIF, WEBP.']]);
    exit;
}

$upload_dir = dirname(__DIR__) . '/uploads/page-content';
if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true)) {
    http_response_code(500);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Unable to create upload directory.']]);
    exit;
}

$basename = bin2hex(random_bytes(12)) . '.' . $mime_to_ext[$mime];
$target = $upload_dir . '/' . $basename;

if (!move_uploaded_file($tmp_name, $target)) {
    http_response_code(500);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => 'Unable to save uploaded image.']]);
    exit;
}

$url = '../uploads/page-content/' . $basename;
echo json_encode([
    'uploaded' => 1,
    'fileName' => $basename,
    'url' => $url,
]);
