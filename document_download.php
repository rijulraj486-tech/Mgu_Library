<?php
/**
 * Authenticated document delivery for membership and Grammarly applications.
 * Sensitive uploads must never be linked directly from the public uploads path.
 */
require_once __DIR__ . '/config/session_helper.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/upload_helper.php';

mgu_require_session();

$is_admin = !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$is_staff = !empty($_SESSION['staff_logged_in']) && !empty($_SESSION['staff_id']);
if (!$is_admin && !$is_staff) {
    http_response_code(403);
    exit('Authorised access is required.');
}

$source = (string) ($_GET['source'] ?? '');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$field = (string) ($_GET['field'] ?? '');

$sources = [
    'membership' => [
        'table' => 'library_membership',
        'fields' => ['photo', 'signature', 'recommendation', 'payment_receipt', 'appointment_order', 'graduate_recommendation', 'principal_recommendation', 'guide_recommendation', 'dr_ar_recommendation', 'dasp_recommendation'],
    ],
    'grammarly' => [
        'table' => 'grammarly_applications',
        'fields' => ['signature', 'recommendation'],
    ],
];

if (!$id || !isset($sources[$source]) || !in_array($field, $sources[$source]['fields'], true) || ($source === 'grammarly' && !$is_admin)) {
    http_response_code(404);
    exit('Document not found.');
}

try {
    $stmt = $pdo->prepare('SELECT ' . $field . ' FROM ' . $sources[$source]['table'] . ' WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $relative_path = trim((string) $stmt->fetchColumn());
} catch (PDOException $exception) {
    error_log('Protected document lookup failed: ' . $exception->getMessage());
    http_response_code(404);
    exit('Document not found.');
}
if ($relative_path === '' || str_contains($relative_path, "\0")) {
    http_response_code(404);
    exit('Document not found.');
}

$relative_path = ltrim(str_replace('\\', '/', $relative_path), '/');
$private_root = realpath(mgu_private_upload_directory(''));
$uploads_root = realpath(__DIR__ . '/uploads');
if (str_starts_with($relative_path, 'memberships/')) {
    $document_path = $private_root ? realpath($private_root . DIRECTORY_SEPARATOR . $relative_path) : false;
    $allowed_root = $private_root;
} else {
    // Legacy records can still be delivered through this authenticated route.
    $document_path = $uploads_root ? realpath($uploads_root . DIRECTORY_SEPARATOR . $relative_path) : false;
    $allowed_root = $uploads_root;
}
if (!$allowed_root || !$document_path || strpos($document_path, $allowed_root . DIRECTORY_SEPARATOR) !== 0 || !is_file($document_path)) {
    http_response_code(404);
    exit('Document not found.');
}

$allowed_mimes = ['image/jpeg', 'image/png', 'application/pdf'];
if (strtolower(pathinfo($document_path, PATHINFO_EXTENSION)) === 'enc') {
    $decrypted = mgu_decrypt_private_file($document_path, $allowed_mimes);
    if ($decrypted === false) {
        error_log('MGU encrypted document delivery failed for ' . $source . ' application ' . $id . '.');
        http_response_code(404);
        exit('Document not found.');
    }
    $content = $decrypted['content'];
    $mime = $decrypted['mime'];
} else {
    // Backward compatibility for records uploaded before encryption was enabled.
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($document_path);
    if (!in_array($mime, $allowed_mimes, true)) {
        http_response_code(415);
        exit('Unsupported document type.');
    }
    $content = @file_get_contents($document_path);
    if ($content === false) {
        http_response_code(404);
        exit('Document not found.');
    }
}

$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) strlen($content));
header('Content-Disposition: inline; filename="document.' . $extensions[$mime] . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: sandbox');
echo $content;
exit;
