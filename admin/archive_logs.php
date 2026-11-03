<?php
$page_title = 'Archive Activity Logs';
require_once __DIR__ . '/partials/header.php';
require_once dirname(__DIR__) . '/config/staff_module.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('This operation requires a CSRF-protected POST request.');
}

require_csrf();

$archiveDir = __DIR__ . '/log_archives';

if (!is_dir($archiveDir)) {
    mkdir($archiveDir, 0777, true);
}

/*
|--------------------------------------------------------------------------
| Get logs older than 30 days
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT *
    FROM activity_logs
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
");

$stmt->execute();

$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$logs) {
    die('No logs older than 30 days.');
}

/*
|--------------------------------------------------------------------------
| Create CSV file
|--------------------------------------------------------------------------
*/

$fileName = 'activity_logs_' . date('Y_m_d_H_i_s') . '.csv';

$filePath = $archiveDir . '/' . $fileName;

$file = fopen($filePath, 'w');
if ($file === false) {
    throw new RuntimeException('Unable to create the activity-log archive.');
}

fputcsv($file, array_keys($logs[0]));

foreach ($logs as $row) {
    fputcsv($file, $row);
}

fclose($file);

/*
|--------------------------------------------------------------------------
| Delete archived logs
|--------------------------------------------------------------------------
*/

$delete = $pdo->prepare("
    DELETE
    FROM activity_logs
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
");

$delete->execute();

echo '<div class="alert alert-success">Archive completed successfully.</div>';
require __DIR__ . '/partials/footer.php';
