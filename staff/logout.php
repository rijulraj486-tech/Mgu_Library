<?php
require_once '../config/staff_module.php';
mgu_require_session();

if (!empty($_SESSION['staff_id'])) {
    staff_log_action($pdo, (int) $_SESSION['staff_id'], null, 'Staff Logout', 'Staff signed out.');
}

unset(
    $_SESSION['staff_logged_in'],
    $_SESSION['staff_id'],
    $_SESSION['staff_username'],
    $_SESSION['staff_name']
);

header('Location: login.php');
exit;
