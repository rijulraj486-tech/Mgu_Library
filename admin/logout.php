<?php
// admin/logout.php
// This script logs the admin out.

require_once '../config/session_helper.php';

mgu_require_session();

mgu_end_session();

// Redirect to login page.
header("location: login.php");
exit;
?>
