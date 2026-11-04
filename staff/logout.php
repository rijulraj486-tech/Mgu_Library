<?php
require_once '../config/staff_module.php';
mgu_require_session();

if (!empty($_SESSION['staff_id'])) {
    staff_log_action($pdo, (int) $_SESSION['staff_id'], null, 'Staff Logout', 'Staff signed out.');
}

mgu_end_session();

header('Location: login.php');
exit;
