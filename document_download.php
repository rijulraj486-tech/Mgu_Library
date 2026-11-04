<?php
/**
 * Authenticated document delivery for membership and Grammarly applications.
 * Sensitive uploads must never be linked directly from the public uploads path.
 */
require_once __DIR__ . '/config/session_helper.php';
require_once __DIR__ . '/config/database.php';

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

$uploads_root = realpath(__DIR__ . '/uploads');
$document_path = $uploads_root ? realpath($uploads_root . DIRECTORY_SEPARATOR . ltrim($relative_path, '/\\')) : false;
if (!$uploads_root || !$document_path || strpos($document_path, $uploads_root . DIRECTORY_SEPARATOR) !== 0 || !is_file($document_path)) {
    http_response_code(404);
    exit('Document not found.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($document_path);
$allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
if (!in_array($mime, $allowed_mimes, true)) {
    http_response_code(415);
    exit('Unsupported document type.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($document_path));
header('Content-Disposition: inline; filename="document.' . pathinfo($document_path, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($document_path);
exit;
