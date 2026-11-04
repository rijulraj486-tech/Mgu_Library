<?php
// admin/partials/header.php
require_once dirname(__DIR__, 2) . '/config/session_helper.php';

if (!ob_get_level()) {
    ob_start();
}
if (!function_exists('admin_redirect')) {
    function admin_redirect($url) {
        $url = (string) $url;

        if (!headers_sent()) {
            header('Location: ' . $url);
        } else {
            $safe_url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
            echo '<noscript><meta http-equiv="refresh" content="0;url=' . $safe_url . '"></noscript>';
            echo '<p class="p-3">Redirecting... <a href="' . $safe_url . '">Continue</a></p>';
        }

        exit;
    }
}
if (session_status() === PHP_SESSION_NONE) {
    mgu_require_session();
}
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if (basename($_SERVER['PHP_SELF']) != 'login.php') {
        admin_redirect('login.php');
    }
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (!function_exists('require_csrf')) {
    function require_csrf() {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
    }
}
echo "<script>try{localStorage.setItem('mgu_admin_session_changed', Date.now().toString());}catch(e){}</script>";
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/config/security.php';
require_once dirname(__DIR__, 2) . '/config/upload_helper.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Admin Panel'; ?> - MGU Library</title>
    <link rel="stylesheet" href="../css/bootstrap.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/css/intlTelInput.css"/>
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/js/intlTelInput.min.js"></script>
</head>
<body>
    <div class="d-flex" id="wrapper">
        <!-- Sidebar Navigation -->
        <div class="bg-dark border-right" id="sidebar-wrapper">
            <div class="sidebar-heading">MGU Library Admin </div>
            <div class="list-group list-group-flush">
                <a href="index.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="manage_pages.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-file-alt"></i> Manage Pages</a>
                <a href="manage_calendar.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-calendar-alt"></i> Manage Events</a>
                <a href="manage_news.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-newspaper"></i> Manage News</a>
                <a href="manage_albums.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-images"></i> Manage Gallery</a>
                <a href="manage_systems.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-link"></i> Manage Systems</a>
                <a href="manage_services.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-concierge-bell"></i> Manage Services</a>
                <a href="manage_memberships.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-users"></i> Membership</a>
                <a href="manage_temporary_memberships.php" class="list-group-item list-group-item-action bg-dark pl-5"><i class="fas fa-user-clock"></i> Temporary Memberships</a>
                <a href="manage_student_memberships.php" class="list-group-item list-group-item-action bg-dark pl-5"><i class="fas fa-graduation-cap"></i> Student Memberships</a>
                <a href="manage_faculty_memberships.php" class="list-group-item list-group-item-action bg-dark pl-5"><i class="fas fa-chalkboard-teacher"></i> Faculty Memberships</a>
                <a href="manage_research_scholar_memberships.php" class="list-group-item list-group-item-action bg-dark pl-5"><i class="fas fa-flask"></i> Research Scholar Memberships</a>
                <a href="manage_non_teaching_staff_memberships.php" class="list-group-item list-group-item-action bg-dark pl-5"><i class="fas fa-briefcase"></i> Non-Teaching Staff Memberships</a>
                <a href="manage_graduate_memberships.php" class="list-group-item list-group-item-action bg-dark pl-5"><i class="fas fa-certificate"></i> Graduate Memberships</a>
                <a href="manage_dasp_memberships.php" class="list-group-item list-group-item-action bg-dark pl-5"><i class="fas fa-book"></i> DASP Memberships</a>
                <a href="manage_institutional_memberships.php" class="list-group-item list-group-item-action bg-dark pl-5"><i class="fas fa-university"></i> Institutional Memberships</a>
                <a href="manage_staff.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-user-shield"></i> Staff Management</a>
                <a href="staff_recommendations.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-clipboard-check"></i> Staff Recommendations</a>
                <a href="staff_messages.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-envelope"></i> Staff Messages</a>
                <a href="staff_activity_logs.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-history"></i> Activity Logs</a>
                <a href="manage_grammarly.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-spell-check"></i> Grammarly Applications</a>
                <a href="manage_quillbot.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-robot"></i> QuillBot Applications</a>
               
                
                <!-- NEW LINKS ADDED HERE -->
                <a href="manage_resources.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-book"></i> Manage Resources</a>
                <a href="manage_new_arrivals.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-book-reader"></i> New Arrivals</a>
                <a href="manage_research_support.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-flask"></i> Manage Research Support</a>
                <a href="manage_contact_messages.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-envelope-open-text"></i> Contact Messages</a>
                <!-- END OF NEW LINKS -->

                <a href="manage_team.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-users"></i> Manage Team</a>
                <a href="manage_department_library.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-building"></i> Department Library</a>
                <a href="manage_timings.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-clock"></i> Manage Timings</a>
                <a href="logout.php" class="list-group-item list-group-item-action bg-dark"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <!-- Main Content Area -->
        <div id="page-content-wrapper">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="collapse navbar-collapse">
                    <ul class="navbar-nav ml-auto mt-2 mt-lg-0">
                        <li class="nav-item">
                            <span class="navbar-text">
                                Welcome, <?php echo isset($_SESSION['admin_username']) ? htmlspecialchars($_SESSION['admin_username']) : 'Admin'; ?>
                            </span>
                        </li>
                    </ul>
                </div>
            </nav>
            <div class="container-fluid p-4">

