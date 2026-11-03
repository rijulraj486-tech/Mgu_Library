<?php
require_once dirname(__DIR__, 2) . '/config/staff_module.php';

if (!ob_get_level()) {
    ob_start();
}

staff_require_login();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$current_page = basename($_SERVER['PHP_SELF']);
$nav_items = [
    ['file' => 'index.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
    ['file' => 'applications.php', 'icon' => 'fas fa-users', 'label' => 'Membership Applications'],
    ['file' => 'document_verification.php', 'icon' => 'fas fa-file-alt', 'label' => 'Document Verification'],
    ['file' => 'messages.php', 'icon' => 'fas fa-envelope', 'label' => 'Messages'],
    ['file' => 'activity_logs.php', 'icon' => 'fas fa-history', 'label' => 'Activity Logs'],
    ['file' => 'profile.php', 'icon' => 'fas fa-user-circle', 'label' => 'Profile'],
    ['file' => 'logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?php echo staff_h($page_title ?? 'Staff Panel'); ?> - MGU Library</title>
    <link rel="stylesheet" href="../css/bootstrap.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <div class="d-flex" id="wrapper">
        <div class="bg-dark border-right" id="sidebar-wrapper">
            <div class="sidebar-heading">MGU Library Staff</div>
            <div class="list-group list-group-flush">
                <?php foreach ($nav_items as $item): ?>
                    <a href="<?php echo staff_h($item['file']); ?>" class="list-group-item list-group-item-action bg-dark <?php echo $current_page === $item['file'] ? 'active' : ''; ?>">
                        <i class="<?php echo staff_h($item['icon']); ?>"></i><?php echo staff_h($item['label']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div id="page-content-wrapper">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <span class="navbar-text ml-auto">Welcome, <?php echo staff_h(staff_current_name()); ?></span>
            </nav>
            <div class="container-fluid p-4">
